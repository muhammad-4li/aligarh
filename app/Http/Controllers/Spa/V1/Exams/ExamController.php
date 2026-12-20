<?php

namespace App\Http\Controllers\Spa\V1\Exams;

use App\Http\Controllers\Controller;
use App\Model\AcademicSession;
use App\Model\Exam;
use App\Model\ExamRemark;
use App\OpenApi\Spa\ExamInput;
use App\OpenApi\Spa\ExamListResponse;
use App\OpenApi\Spa\ExamResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exams of the user's academic session. As on the classic screen, a session has one exam of each kind
 * (config/examcategories.php: "Assessment Test", "Exam"). Only active exams take marks and show in reports.
 * New (D21): the dates must fall inside the session and the description may be left empty.
 */
class ExamController extends Controller
{
    #[OA\Operation\Get(path: '/exams', operationId: 'listExams', summary: 'Exams of the academic session, by start date', tags: ['Exams'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(ExamListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): JsonResponse
    {
        $exams = Exam::query()->where('academic_session_id', $request->user()->academic_session)->orderBy('start_date')->orderBy('id')->get();
        $withResults = ExamRemark::query()->whereIn('exam_id', $exams->modelKeys() ?: [0])->distinct()->pluck('exam_id')->all();

        return response()->json([
            'data' => $exams->map(fn (Exam $exam) => $this->toApi($exam, in_array($exam->id, $withResults)))->values(),
            'kinds' => collect(config('examcategories'))->map(fn ($name, $id) => ['id' => (int) $id, 'name' => $name])->values(),
        ]);
    }

    #[OA\Operation\Post(path: '/exams', operationId: 'addExam', summary: 'Add an exam to the academic session', tags: ['Exams'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(ExamInput::class))]
    #[OA\Response(response: 201, description: 'Added', content: new OA\Schema\Ref(ExamResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $exam = new Exam();
        $exam->academic_session_id = $request->user()->academic_session;
        $exam->created_by = $request->user()->id;
        $this->fill($exam, $this->validated($request));
        $exam->save();

        return response()->json(['data' => $this->toApi($exam->refresh(), false)], Response::HTTP_CREATED);
    }

    #[OA\Operation\Put(path: '/exams/{id}', operationId: 'updateExam', summary: 'Change an exam', tags: ['Exams'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(ExamInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(ExamResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, int $id): JsonResponse
    {
        $exam = Exam::query()->where('academic_session_id', $request->user()->academic_session)->findOrFail($id);
        $exam->updated_by = $request->user()->id;
        $this->fill($exam, $this->validated($request, $exam));
        $exam->save();

        return response()->json(['data' => $this->toApi($exam->refresh(), ExamRemark::query()->where('exam_id', $exam->id)->exists())]);
    }

    private function validated(Request $request, ?Exam $exam = null): array
    {
        $data = $request->validate([
            'kind_id' => ['required', 'integer', Rule::in(array_keys(config('examcategories')))],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1024'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'active' => ['required', 'boolean'],
        ], ['end_date.after_or_equal' => 'The exam cannot end before it starts.']);

        $session = AcademicSession::query()->find($request->user()->academic_session)
            ?? throw ValidationException::withMessages(['start_date' => 'Choose the academic session you are working in first.']);
        if ($data['start_date'] < $session->getRawOriginal('start') || $data['end_date'] > $session->getRawOriginal('end')) {
            throw ValidationException::withMessages(['start_date' => "The exam must fall inside the {$session->title} session."]);
        }

        $taken = Exam::query()
            ->where('academic_session_id', $session->id)
            ->where('category_id', $data['kind_id'])
            ->when($exam, fn ($query) => $query->whereKeyNot($exam->id))
            ->first();
        if ($taken) {
            $kind = config('examcategories')[$data['kind_id']];
            throw ValidationException::withMessages(['kind_id' => "This session already has an exam of the kind \"{$kind}\": {$taken->name}. Change that exam instead."]);
        }

        return $data;
    }

    private function fill(Exam $exam, array $data): void
    {
        $exam->category_id = $data['kind_id'];
        $exam->name = trim($data['name']);
        $exam->description = trim((string) ($data['description'] ?? '')) ?: null;
        $exam->start_date = $data['start_date'];
        $exam->end_date = $data['end_date'];
        $exam->active = $data['active'] ? 1 : 0;
    }

    private function toApi(Exam $exam, bool $hasResults): array
    {
        return [
            'id' => $exam->id,
            'name' => $exam->name,
            'kind' => ['id' => (int) $exam->category_id, 'name' => config('examcategories')[$exam->category_id] ?? 'Other'],
            'description' => $exam->description ?: null,
            'start_date' => $exam->getRawOriginal('start_date'),
            'end_date' => $exam->getRawOriginal('end_date'),
            'active' => (bool) $exam->active,
            'has_results' => $hasResults,
        ];
    }
}
