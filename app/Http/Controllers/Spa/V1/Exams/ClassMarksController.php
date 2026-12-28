<?php

namespace App\Http\Controllers\Spa\V1\Exams;

use App\Http\Controllers\Controller;
use App\Model\Classe;
use App\Model\Exam;
use App\Model\Section;
use App\Model\StudentResult;
use App\Model\Subject;
use App\Model\SubjectResultAttribute;
use App\OpenApi\Spa\ClassMarksGridResponse;
use App\OpenApi\Spa\GridChangesInput;
use App\Services\Exams\ExamMarks;
use App\Support\GridChanges;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Spec as OA;

/**
 * Every subject's marks of a class on one grid (the classic "bulk results", done safely): a column is
 * "<subject id>:<part name>", a cell is a number, "A" for absent or empty for not entered. Unlike the
 * classic screen, an empty cell is never saved as 0, marks cannot be above the maximum, and marks someone
 * else changed meanwhile are not overwritten.
 */
class ClassMarksController extends Controller
{
    public const ABSENT = 'A';

    public function __construct(private ExamMarks $marks) {}

    #[OA\Operation\Get(path: '/exams/{exam}/classes/{class}/marks', operationId: 'classMarksGrid', summary: "Every subject's marks of a class", tags: ['Exams'])]
    #[OA\Parameter\Path(name: 'exam', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Path(name: 'class', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(ClassMarksGridResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No active exam in the session, or no class, with this id')]
    public function show(Request $request, int $exam, int $class): JsonResponse
    {
        return response()->json(['data' => $this->grid($this->exam($request, $exam), Classe::query()->findOrFail($class))]);
    }

    #[OA\Operation\Put(path: '/exams/{exam}/classes/{class}/marks', operationId: 'saveClassMarksGrid', summary: 'Save the changed marks of a class', description: 'All or nothing. A student needs every part of a subject, or none (which removes their marks for it).', tags: ['Exams'])]
    #[OA\Parameter\Path(name: 'exam', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Path(name: 'class', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(GridChangesInput::class))]
    #[OA\Response(response: 200, description: 'Saved; the grid as it now stands', content: new OA\Schema\Ref(ClassMarksGridResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No active exam in the session, or no class, with this id')]
    #[OA\Response(response: 409, description: 'Someone else changed one of these marks meanwhile; nothing is saved', content: new OA\Schema\Ref(\App\OpenApi\Spa\Message::class))]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function save(Request $request, int $exam, int $class): JsonResponse
    {
        $exam = $this->exam($request, $exam);
        $class = Classe::query()->findOrFail($class);
        $changes = GridChanges::read($request);

        DB::transaction(function () use ($exam, $class, $changes, $request) {
            $this->marks->lock($exam);
            $grid = $this->grid($exam, $class);
            $cells = collect($grid['students'])->mapWithKeys(fn (array $student) => [$student['id'] => (array) $student['cells']]);
            $subjects = collect($grid['subjects'])->keyBy('id');
            $changes->refuseIfChanged(fn (int $student, string $column) => (string) ($cells[$student][$column] ?? ''));

            $problems = [];
            $rows = [];
            foreach ($changes->byRow() as $student => $texts) {
                foreach ($texts->keys()->groupBy(fn (string $column) => (int) strtok($column, ':')) as $subjectId => $columns) {
                    $subject = $subjects->get($subjectId);
                    if (! $cells->has($student) || $subject === null || $columns->diff($this->columns($subject))->isNotEmpty()) {
                        $problems[GridChanges::key($student, $columns->first())] = 'The class list or the parts of this subject changed. Open the page again.';
                        continue;
                    }
                    $rows[$subjectId][$student] = $this->marksOf($student, $subject, $texts->all() + $cells[$student], $problems);
                }
            }
            GridChanges::refuse($problems);

            $models = Subject::query()->whereKey(array_keys($rows))->get()->keyBy('id');
            foreach ($rows as $subjectId => $students) {
                $this->marks->write($exam, $models[$subjectId], $subjects[$subjectId]['parts'], $students, (int) $request->user()->id);
            }
        });

        return response()->json(['data' => $this->grid($exam, $class)]);
    }

    /** @return list<string> */
    private function columns(array $subject): array
    {
        return array_map(fn (array $part) => "{$subject['id']}:{$part['name']}", $subject['parts']);
    }

    /**
     * One student's marks for one subject, from the grid's texts; null when every part is empty.
     *
     * @param  array<string, string>  $texts
     * @param  array<string, string>  $problems
     */
    private function marksOf(int $student, array $subject, array $texts, array &$problems): ?array
    {
        $marks = [];
        $empty = [];
        foreach ($subject['parts'] as $part) {
            $column = "{$subject['id']}:{$part['name']}";
            $text = $texts[$column] ?? '';
            $absent = strcasecmp($text, self::ABSENT) === 0;
            if ($text === '') {
                $empty[] = $column;
            } elseif (! $absent && ! preg_match('/^\d{1,4}(\.\d{1,2})?$/', $text)) {
                $problems[GridChanges::key($student, $column)] = 'Enter a number, or A for absent.';
            } elseif (! $absent && (float) $text > $part['marks']) {
                $problems[GridChanges::key($student, $column)] = "Out of {$part['marks']}.";
            }
            $marks[] = ['name' => $part['name'], 'marks' => $absent ? 0.0 : (float) $text, 'attendance' => ! $absent];
        }
        if (count($empty) === count($subject['parts'])) {
            return null;
        }
        foreach ($empty as $column) {
            $problems[GridChanges::key($student, $column)] = 'Enter every part, or A for absent.';
        }

        return $marks;
    }

    private function exam(Request $request, int $id): Exam
    {
        return Exam::query()->where('academic_session_id', $request->user()->academic_session)->where('active', 1)->findOrFail($id);
    }

    private function grid(Exam $exam, Classe $class): array
    {
        $sheets = SubjectResultAttribute::query()->where(['exam_id' => $exam->id, 'class_id' => $class->id])->get()->keyBy('subject_id');
        $results = StudentResult::query()->whereIn('subject_result_attribute_id', $sheets->pluck('id'))->get()
            ->groupBy('student_id')->map(fn ($rows) => $rows->keyBy('subject_id'));
        $sections = Section::query()->where('class_id', $class->id)->pluck('name', 'id');
        $subjects = $this->marks->subjects($class->id)->map(function (Subject $subject) use ($sheets) {
            $parts = $this->marks->parts($subject, $sheets->get($subject->id));

            return ['id' => $subject->id, 'name' => $subject->name, 'parts' => $parts, 'total_marks' => array_sum(array_column($parts, 'marks'))];
        })->values();

        return [
            'exam' => ['id' => $exam->id, 'name' => $exam->name],
            'class' => ['id' => $class->id, 'name' => $class->name],
            'subjects' => $subjects->all(),
            'students' => $this->marks->students($exam, $class->id)->map(function ($student) use ($subjects, $results, $sections) {
                $cells = [];
                foreach ($subjects as $subject) {
                    $marks = $this->marks->read($results->get($student->id)?->get($subject['id']), $subject['parts']);
                    foreach ($subject['parts'] as $index => $part) {
                        $mark = $marks[$index] ?? null;
                        $cells["{$subject['id']}:{$part['name']}"] = match (true) {
                            $mark === null => '',
                            ! $mark['present'] => self::ABSENT,
                            $mark['marks'] === null => '',
                            default => (string) $mark['marks'],
                        };
                    }
                }

                return [
                    'id' => $student->id,
                    'name' => $student->name,
                    'gr_no' => $student->gr_no ?: null,
                    // Their section now; one of another class (after a promotion) says nothing here.
                    'section' => $sections[$student->section_id] ?? null,
                    'cells' => (object) $cells,
                ];
            })->values()->all(),
        ];
    }
}
