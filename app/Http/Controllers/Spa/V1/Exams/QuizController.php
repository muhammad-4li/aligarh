<?php

namespace App\Http\Controllers\Spa\V1\Exams;

use App\Http\Controllers\Controller;
use App\Model\Quiz;
use App\Model\QuizResult;
use App\Model\Student;
use App\Model\Subject;
use App\OpenApi\Spa\QuizInput;
use App\OpenApi\Spa\QuizListResponse;
use App\OpenApi\Spa\QuizResponse;
use App\OpenApi\Spa\QuizResultsInput;
use App\OpenApi\Spa\QuizResultsResponse;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class quizzes (short tests) of the academic session and their marks.
 * New (D24): the students are the class list of the quiz's session (and its section, when set);
 * a quiz's date must be in the session; clearing a student's mark removes it.
 * A new quiz names its subject when the class has any, so the performance reports can use it; quizzes
 * from before (and from the classic screen) may have none until someone edits them.
 */
class QuizController extends Controller
{
    #[OA\Operation\Get(path: '/quizzes', operationId: 'listQuizzes', summary: 'Quizzes of the academic session, newest first', tags: ['Exams'])]
    #[OA\Parameter\Query(name: 'search', description: 'Title', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'filter[class_id]', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'sort', schema: new OA\Schema(type: 'string', enum: ['date', '-date', 'title', '-title']))]
    #[OA\Parameter\Query(name: 'filter[section_id]', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'filter[subject_id]', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'filter[teacher_id]', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'filter[from]', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[to]', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[marked]', description: '1 with marks entered, 0 with none', schema: new OA\Schema(type: 'string', enum: ['1', '0']))]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'per_page', schema: new OA\Schema(type: 'integer', maximum: 100))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(QuizListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): JsonResponse
    {
        $query = Quiz::query()->where('academic_session_id', $request->user()->academic_session)
            ->with(['class:id,name', 'section:id,name', 'subject:id,name', 'teacher:id,name'])
            ->withCount('quizResults as marked');
        match (ListQuery::filters($request)['marked'] ?? '') {
            '1' => $query->has('quizResults'),
            '0' => $query->doesntHave('quizResults'),
            default => null,
        };
        $page = ListQuery::for($request)
            ->searchable('title')
            ->sortable(['date' => 'date', 'title' => 'title'])
            ->filterable(['class_id', 'section_id', 'subject_id', 'teacher_id'])
            ->datedBy('date')
            ->defaultSort('-date')
            ->paginate($query);

        return response()->json([
            'data' => collect($page->items())->map(fn (Quiz $quiz) => $this->toApi($quiz))->values(),
            'meta' => [
                'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(),
                'total' => $page->total(), 'from' => $page->firstItem(), 'to' => $page->lastItem(), 'path' => $page->path(),
            ],
        ]);
    }

    #[OA\Operation\Post(path: '/quizzes', operationId: 'addQuiz', summary: 'Add a quiz', tags: ['Exams'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(QuizInput::class))]
    #[OA\Response(response: 201, description: 'Added', content: new OA\Schema\Ref(QuizResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $quiz = Quiz::query()->create($this->validated($request));

        return response()->json(['data' => $this->toApi($this->find($request, $quiz->id))], Response::HTTP_CREATED);
    }

    #[OA\Operation\Put(path: '/quizzes/{id}', operationId: 'updateQuiz', summary: 'Change a quiz', description: 'The class cannot change once marks are entered.', tags: ['Exams'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(QuizInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(QuizResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, string $id): JsonResponse
    {
        $quiz = $this->find($request, $id);
        $data = $this->validated($request, $quiz);
        if ($quiz->marked && ((int) $data['class_id'] !== (int) $quiz->class_id)) {
            throw ValidationException::withMessages(['class_id' => 'Marks are entered for this quiz, so its class cannot change.']);
        }
        $highest = (float) QuizResult::query()->where('quiz_id', $quiz->id)->where('present', 1)->max(DB::raw('CAST(obtain_marks AS DECIMAL(8,2))'));
        if ($highest > $data['total_marks']) {
            throw ValidationException::withMessages(['total_marks' => "A student already has {$highest} marks, so the total cannot be less than that."]);
        }
        $quiz->update($data);

        return response()->json(['data' => $this->toApi($this->find($request, $id))]);
    }

    #[OA\Operation\Delete(path: '/quizzes/{id}', operationId: 'deleteQuiz', summary: 'Delete a quiz and its marks', tags: ['Exams'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Response(response: 204, description: 'Deleted')]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function destroy(Request $request, string $id): Response
    {
        $quiz = $this->find($request, $id);
        DB::transaction(function () use ($quiz) {
            $quiz->quizResults()->delete();
            $quiz->delete();
        });

        return response()->noContent();
    }

    #[OA\Operation\Get(path: '/quizzes/{id}/results', operationId: 'quizResults', summary: "A quiz's students and their marks", tags: ['Exams'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(QuizResultsResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function results(Request $request, string $id): JsonResponse
    {
        return response()->json(['data' => $this->resultsFor($this->find($request, $id))]);
    }

    #[OA\Operation\Put(path: '/quizzes/{id}/results', operationId: 'saveQuizResults', summary: "Save a quiz's marks", description: 'A present student with no marks has any saved mark removed.', tags: ['Exams'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(QuizResultsInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(QuizResultsResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function saveResults(Request $request, string $id): JsonResponse
    {
        $quiz = $this->find($request, $id);
        $data = $request->validate([
            'results' => ['present', 'array', 'max:500'],
            'results.*.student_id' => ['required', 'integer', 'distinct'],
            'results.*.present' => ['required', 'boolean'],
            'results.*.marks' => ['present', 'nullable', 'numeric', 'min:0'],
        ]);
        $students = $this->students($quiz)->keyBy('id');
        $total = (float) $quiz->total_marks;

        foreach ($data['results'] as $index => $row) {
            if (! $students->has($row['student_id'])) {
                throw ValidationException::withMessages(["results.{$index}.student_id" => 'This student is not in the class for this quiz.']);
            }
            if ($row['present'] && $row['marks'] !== null && $row['marks'] > $total) {
                throw ValidationException::withMessages(["results.{$index}.marks" => "{$students[$row['student_id']]->name}: the quiz is out of {$this->number($total)}."]);
            }
        }

        DB::transaction(function () use ($quiz, $data) {
            $existing = QuizResult::query()->where('quiz_id', $quiz->id)->get()->keyBy('student_id');
            foreach ($data['results'] as $row) {
                $result = $existing->get($row['student_id']);
                if ($row['present'] && $row['marks'] === null) {
                    $result?->delete();
                    continue;
                }
                $result ??= new QuizResult(['quiz_id' => $quiz->id, 'student_id' => $row['student_id']]);
                $result->present = $row['present'] ? 1 : 0;
                $result->obtain_marks = $row['present'] ? $this->number((float) $row['marks']) : '0';
                $result->save();
            }
        });

        return response()->json(['data' => $this->resultsFor($quiz)]);
    }

    private function validated(Request $request, ?Quiz $quiz = null): array
    {
        $classId = $request->integer('class_id');
        // An old quiz without a subject may stay that way; a class without subjects has none to choose.
        $needsSubject = (! $quiz || $quiz->subject_id) && Subject::query()->where('class_id', $classId)->exists();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date_format:Y-m-d'],
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')],
            'section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')->where('class_id', $classId)],
            'subject_id' => [$needsSubject ? 'required' : 'nullable', 'integer', Rule::exists('subjects', 'id')->where('class_id', $classId)],
            'teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')],
            'total_marks' => ['required', 'numeric', 'gt:0', 'max:200'],
        ], ['section_id.exists' => 'Choose a section of this class.', 'subject_id.required' => 'Choose the subject.', 'subject_id.exists' => 'Choose a subject of this class.', 'total_marks.gt' => 'The quiz needs some marks.']);

        $session = \App\Model\AcademicSession::query()->find($request->user()->academic_session);
        if (! $session || $data['date'] < $session->getRawOriginal('start') || $data['date'] > $session->getRawOriginal('end')) {
            throw ValidationException::withMessages(['date' => 'Choose a day in the academic session you are working in.']);
        }

        return [
            'title' => trim($data['title']),
            'date' => $data['date'],
            'class_id' => $data['class_id'],
            'section_id' => $data['section_id'] ?? null,
            'subject_id' => $data['subject_id'] ?? null,
            'teacher_id' => $data['teacher_id'] ?? null,
            'total_marks' => $this->number((float) $data['total_marks']),
        ];
    }

    private function find(Request $request, string $id): Quiz
    {
        return Quiz::query()->where('academic_session_id', $request->user()->academic_session)
            ->with(['class:id,name', 'section:id,name', 'subject:id,name', 'teacher:id,name'])
            ->withCount('quizResults as marked')
            ->findOrFail($id);
    }

    private function students(Quiz $quiz): Collection
    {
        return Student::query()
            ->join('academic_session_history as history', 'students.id', '=', 'history.student_id')
            ->where('history.academic_session_id', $quiz->academic_session_id)
            ->where('history.class_id', $quiz->class_id)
            ->when($quiz->section_id, fn ($query, $section) => $query->where('students.section_id', $section))
            ->where(fn ($query) => $query->where('students.active', 1)->orWhere('students.date_of_leaving', '>=', $quiz->date))
            ->orderBy('students.name')
            ->get(['students.id', 'students.name', 'students.gr_no']);
    }

    private function resultsFor(Quiz $quiz): array
    {
        $results = QuizResult::query()->where('quiz_id', $quiz->id)->get()->keyBy('student_id');

        return [
            'quiz' => $this->toApi($this->freshCount($quiz)),
            'students' => $this->students($quiz)->map(function ($student) use ($results) {
                $result = $results->get($student->id);

                return [
                    'id' => $student->id,
                    'name' => $student->name,
                    'gr_no' => $student->gr_no ?: null,
                    'present' => $result ? (bool) $result->present : null,
                    'marks' => $result && $result->present && is_numeric($result->obtain_marks) ? (float) $result->obtain_marks : null,
                ];
            })->values()->all(),
        ];
    }

    private function freshCount(Quiz $quiz): Quiz
    {
        $quiz->marked = QuizResult::query()->where('quiz_id', $quiz->id)->count();

        return $quiz;
    }

    private function toApi(Quiz $quiz): array
    {
        return [
            'id' => $quiz->id,
            'title' => $quiz->title,
            'date' => $quiz->getRawOriginal('date') ?? $quiz->date,
            'class' => $quiz->class ? ['id' => $quiz->class->id, 'name' => $quiz->class->name] : null,
            'section' => $quiz->section ? ['id' => $quiz->section->id, 'name' => $quiz->section->name] : null,
            'subject' => $quiz->subject ? ['id' => $quiz->subject->id, 'name' => $quiz->subject->name] : null,
            'teacher' => $quiz->teacher ? ['id' => $quiz->teacher->id, 'name' => $quiz->teacher->name] : null,
            'total_marks' => (float) $quiz->total_marks,
            'marked' => (int) ($quiz->marked ?? 0),
        ];
    }

    /** 12.50 → "12.5", 20.0 → "20" (the column holds five characters). */
    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
