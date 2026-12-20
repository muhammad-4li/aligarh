<?php

namespace App\Http\Controllers\Spa\V1\Exams;

use App\Http\Controllers\Controller;
use App\Model\Classe;
use App\Model\Exam;
use App\Model\ExamRemark;
use App\Model\Student;
use App\Model\StudentResult;
use App\Model\Subject;
use App\Model\SubjectResultAttribute;
use App\OpenApi\Spa\ClassMarksResponse;
use App\OpenApi\Spa\ExamRemarksInput;
use App\OpenApi\Spa\ExamRemarksResponse;
use App\OpenApi\Spa\SubjectMarksInput;
use App\OpenApi\Spa\SubjectMarksResponse;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;

/**
 * Marks of an exam, subject by subject, and each student's remarks (the classic "manage result").
 * A subject's marks are split in parts (e.g. Theory 60, Practical 40); each student gets marks for each
 * part or is marked absent for it (0 marks). The parts start from the subject's usual mark parts.
 * New (D22): the students are the class list of the exam's session (not the session they were admitted
 * in), marks cannot be above a part's maximum, and a student whose marks are all cleared loses the result.
 */
class MarksController extends Controller
{
    #[OA\Operation\Get(path: '/exams/{exam}/marks', operationId: 'classMarks', summary: "Where a class's marks stand: each examinable subject with how many students have marks", tags: ['Exams'])]
    #[OA\Parameter\Path(name: 'exam', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'class_id', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(ClassMarksResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No active exam with this id in the session')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function overview(Request $request, int $exam): JsonResponse
    {
        $exam = $this->exam($request, $exam);
        $class = $this->classFrom($request);
        $students = $this->students($exam, $class->id);
        $sheets = SubjectResultAttribute::query()->where(['exam_id' => $exam->id, 'class_id' => $class->id])->get()->keyBy('subject_id');
        $entered = StudentResult::query()->whereIn('subject_result_attribute_id', $sheets->pluck('id')->all() ?: [0])
            ->whereIn('student_id', $students->modelKeys() ?: [0])
            ->groupBy('subject_result_attribute_id')->selectRaw('subject_result_attribute_id, count(*) as total')
            ->pluck('total', 'subject_result_attribute_id');

        return response()->json(['data' => [
            'exam' => ['id' => $exam->id, 'name' => $exam->name],
            'class' => ['id' => $class->id, 'name' => $class->name],
            'students' => $students->count(),
            'subjects' => $this->subjects($class->id)->map(function (Subject $subject) use ($sheets, $entered) {
                $sheet = $sheets->get($subject->id);
                $parts = $this->parts($subject, $sheet);

                return [
                    'id' => $subject->id,
                    'name' => $subject->name,
                    'parts' => $parts,
                    'total_marks' => array_sum(array_column($parts, 'marks')),
                    'entered' => $sheet ? (int) ($entered[$sheet->id] ?? 0) : 0,
                ];
            })->values(),
        ]]);
    }

    #[OA\Operation\Get(path: '/exams/{exam}/marks/{subject}', operationId: 'subjectMarks', summary: "One subject's marks sheet for a class", tags: ['Exams'])]
    #[OA\Parameter\Path(name: 'exam', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Path(name: 'subject', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(SubjectMarksResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No active exam or examinable subject with this id')]
    public function show(Request $request, int $exam, int $subject): JsonResponse
    {
        $exam = $this->exam($request, $exam);
        $subject = $this->subject($subject);

        return response()->json(['data' => $this->sheet($exam, $subject)]);
    }

    #[OA\Operation\Put(path: '/exams/{exam}/marks/{subject}', operationId: 'saveSubjectMarks', summary: "Save one subject's marks for its class", description: 'Every student of the class may be sent. A student whose parts are all empty (and not absent) has their result for this subject removed.', tags: ['Exams'])]
    #[OA\Parameter\Path(name: 'exam', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Path(name: 'subject', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(SubjectMarksInput::class))]
    #[OA\Response(response: 200, description: 'Saved; the sheet as it now stands', content: new OA\Schema\Ref(SubjectMarksResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No active exam or examinable subject with this id')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function save(Request $request, int $exam, int $subject): JsonResponse
    {
        $exam = $this->exam($request, $exam);
        $subject = $this->subject($subject);
        $data = $request->validate([
            'parts' => ['required', 'array', 'min:1', 'max:10'],
            'parts.*.name' => ['required', 'string', 'max:64', 'distinct:ignore_case'],
            'parts.*.marks' => ['required', 'integer', 'min:1', 'max:1000'],
            'students' => ['present', 'array', 'max:500'],
            'students.*.id' => ['required', 'integer', 'distinct'],
            'students.*.marks' => ['required', 'array'],
            'students.*.marks.*.marks' => ['present', 'nullable', 'numeric', 'min:0'],
            'students.*.marks.*.present' => ['required', 'boolean'],
        ], [
            'parts.*.name.required' => 'Name this part, e.g. Theory.',
            'parts.*.name.distinct' => 'Two parts have the same name.',
            'parts.*.marks.min' => 'A part needs at least 1 mark.',
        ]);

        $parts = array_map(fn ($part) => ['name' => trim($part['name']), 'marks' => (int) $part['marks']], array_values($data['parts']));
        $roster = $this->students($exam, (int) $subject->class_id)->keyBy('id');
        $rows = [];

        foreach ($data['students'] as $index => $row) {
            if (! $roster->has($row['id'])) {
                throw ValidationException::withMessages(["students.{$index}.id" => 'This student is not in the class for this exam.']);
            }
            if (count($row['marks']) !== count($parts)) {
                throw ValidationException::withMessages(["students.{$index}.marks" => 'Send marks for every part.']);
            }
            $marks = [];
            $empty = true;
            foreach (array_values($row['marks']) as $k => $mark) {
                $present = (bool) $mark['present'];
                $value = $present ? $mark['marks'] : 0;
                if ($present && $value === null) {
                    $marks[] = null;
                    continue;
                }
                $empty = false;
                if ($value > $parts[$k]['marks']) {
                    throw ValidationException::withMessages(["students.{$index}.marks.{$k}.marks" => "{$roster[$row['id']]->name}: {$parts[$k]['name']} is out of {$parts[$k]['marks']}."]);
                }
                $marks[] = ['name' => $parts[$k]['name'], 'marks' => round((float) $value, 2), 'attendance' => $present];
            }
            if (! $empty && in_array(null, $marks, true)) {
                throw ValidationException::withMessages(["students.{$index}.marks" => "{$roster[$row['id']]->name}: enter every part, or mark the part absent."]);
            }
            $rows[$row['id']] = $empty ? null : $marks;
        }

        DB::transaction(function () use ($exam, $subject, $parts, $rows, $request) {
            $sheet = SubjectResultAttribute::query()->firstOrNew(['subject_id' => $subject->id, 'class_id' => $subject->class_id, 'exam_id' => $exam->id]);
            $sheet->total_marks = array_sum(array_column($parts, 'marks'));
            $sheet->attributes = $parts;
            $sheet->save();

            foreach ($rows as $studentId => $marks) {
                if ($marks === null) {
                    StudentResult::query()->where(['subject_result_attribute_id' => $sheet->id, 'student_id' => $studentId])->delete();
                    continue;
                }
                $remark = ExamRemark::query()->firstOrCreate(
                    ['exam_id' => $exam->id, 'class_id' => $subject->class_id, 'student_id' => $studentId],
                    ['remarks' => '', 'rank' => 0],
                );
                $result = StudentResult::query()->firstOrNew(['subject_result_attribute_id' => $sheet->id, 'student_id' => $studentId]);
                $result->fill([
                    'exam_remark_id' => $remark->id,
                    'subject_id' => $subject->id,
                    'exam_id' => $exam->id,
                    'obtain_marks' => $marks,
                    'total_obtain_marks' => array_sum(array_column($marks, 'marks')),
                ]);
                if ($result->exists) {
                    $result->updated_by = $request->user()->id;
                }
                $result->save();
            }
        });

        return response()->json(['data' => $this->sheet($exam, $subject)]);
    }

    #[OA\Operation\Get(path: '/exams/{exam}/remarks', operationId: 'examRemarks', summary: "A class's totals and each student's remarks", description: 'Only students with marks in this exam are listed.', tags: ['Exams'])]
    #[OA\Parameter\Path(name: 'exam', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'class_id', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(ExamRemarksResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No active exam with this id in the session')]
    public function remarks(Request $request, int $exam): JsonResponse
    {
        $exam = $this->exam($request, $exam);
        $class = $this->classFrom($request);

        return response()->json(['data' => $this->remarksFor($exam, $class->id)]);
    }

    #[OA\Operation\Put(path: '/exams/{exam}/remarks', operationId: 'saveExamRemarks', summary: "Save students' remarks", tags: ['Exams'])]
    #[OA\Parameter\Path(name: 'exam', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(ExamRemarksInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(ExamRemarksResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No active exam with this id in the session')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function saveRemarks(Request $request, int $exam): JsonResponse
    {
        $exam = $this->exam($request, $exam);
        $class = $this->classFrom($request);
        $data = $request->validate([
            'remarks' => ['required', 'array', 'max:500'],
            'remarks.*.student_id' => ['required', 'integer', 'distinct'],
            'remarks.*.remarks' => ['present', 'nullable', 'string', 'max:4096'],
        ]);

        $rows = ExamRemark::query()->where(['exam_id' => $exam->id, 'class_id' => $class->id])->get()->keyBy('student_id');
        foreach ($data['remarks'] as $index => $row) {
            if (! $rows->has($row['student_id'])) {
                throw ValidationException::withMessages(["remarks.{$index}.student_id" => 'Enter marks for this student first.']);
            }
        }
        DB::transaction(function () use ($data, $rows) {
            foreach ($data['remarks'] as $row) {
                $remark = $rows[$row['student_id']];
                $remark->remarks = trim((string) $row['remarks']);
                $remark->save();
            }
        });

        return response()->json(['data' => $this->remarksFor($exam, $class->id)]);
    }

    private function exam(Request $request, int $id): Exam
    {
        return Exam::query()->where('academic_session_id', $request->user()->academic_session)->where('active', 1)->findOrFail($id);
    }

    private function subject(int $id): Subject
    {
        return Subject::query()->where('examinable', 1)->findOrFail($id);
    }

    private function classFrom(Request $request): Classe
    {
        $request->validate(['class_id' => ['required', 'integer', Rule::exists('classes', 'id')]]);

        return Classe::query()->findOrFail($request->integer('class_id'));
    }

    private function subjects(int $classId): Collection
    {
        return Subject::query()->where('class_id', $classId)->where('examinable', 1)->orderBy('id')->get(['id', 'name', 'class_id', 'default_attributes']);
    }

    /** The class list of the exam's session: students still studying, or who left after the exam began. */
    private function students(Exam $exam, int $classId): Collection
    {
        return Student::query()
            ->join('academic_session_history as history', 'students.id', '=', 'history.student_id')
            ->where('history.academic_session_id', $exam->academic_session_id)
            ->where('history.class_id', $classId)
            ->where(fn ($query) => $query->where('students.active', 1)->orWhere('students.date_of_leaving', '>=', $exam->getRawOriginal('start_date')))
            ->orderBy('students.name')
            ->get(['students.id', 'students.name', 'students.gr_no']);
    }

    /** @return list<array{name: string, marks: int}> */
    private function parts(Subject $subject, ?SubjectResultAttribute $sheet): array
    {
        $source = $sheet ? json_decode(json_encode($sheet->attributes), true) : ($subject->default_attributes ?? []);
        $parts = collect($source ?: [])
            ->filter(fn ($part) => ! empty($part['name']))
            ->map(fn ($part) => ['name' => (string) $part['name'], 'marks' => (int) ($part['marks'] ?? 0)])
            ->values()->all();

        return $parts ?: [['name' => 'Marks', 'marks' => 100]];
    }

    private function sheet(Exam $exam, Subject $subject): array
    {
        $sheet = SubjectResultAttribute::query()->where(['subject_id' => $subject->id, 'class_id' => $subject->class_id, 'exam_id' => $exam->id])->first();
        $parts = $this->parts($subject, $sheet);
        $students = $this->students($exam, (int) $subject->class_id);
        $results = $sheet
            ? StudentResult::query()->where('subject_result_attribute_id', $sheet->id)->get()->keyBy('student_id')
            : collect();

        return [
            'exam' => ['id' => $exam->id, 'name' => $exam->name],
            'subject' => ['id' => $subject->id, 'name' => $subject->name, 'class_id' => (int) $subject->class_id],
            'parts' => $parts,
            'total_marks' => array_sum(array_column($parts, 'marks')),
            'saved' => (bool) $sheet,
            'students' => $students->map(function ($student) use ($results, $parts) {
                $result = $results->get($student->id);
                $saved = $result ? collect(json_decode(json_encode($result->obtain_marks), true))->keyBy('name') : null;

                return [
                    'id' => $student->id,
                    'name' => $student->name,
                    'gr_no' => $student->gr_no ?: null,
                    'marks' => $saved ? array_map(fn ($part) => [
                        'marks' => isset($saved[$part['name']]) ? (float) $saved[$part['name']]['marks'] : null,
                        'present' => isset($saved[$part['name']]) ? filter_var($saved[$part['name']]['attendance'] ?? true, FILTER_VALIDATE_BOOLEAN) : true,
                    ], $parts) : null,
                    'total' => $result ? (float) $result->total_obtain_marks : null,
                ];
            })->values()->all(),
        ];
    }

    private function remarksFor(Exam $exam, int $classId): array
    {
        $totalMarks = (float) SubjectResultAttribute::query()->where(['exam_id' => $exam->id, 'class_id' => $classId])->sum('total_marks');
        $rows = ExamRemark::query()->where(['exam_id' => $exam->id, 'class_id' => $classId])
            ->with('Student:id,name,gr_no')
            ->withSum('StudentResult as obtained', 'total_obtain_marks')
            ->get()
            ->sortBy(fn ($row) => $row->Student?->name)
            ->values();

        return [
            'total_marks' => $totalMarks,
            'students' => $rows->map(fn (ExamRemark $row) => [
                'id' => (int) $row->student_id,
                'name' => $row->Student?->name ?? 'Removed student',
                'gr_no' => $row->Student?->gr_no ?: null,
                'obtained' => (float) $row->obtained,
                'percentage' => $totalMarks > 0 ? round($row->obtained / $totalMarks * 100, 2) : null,
                'remarks' => $row->remarks ?: null,
            ])->all(),
        ];
    }
}
