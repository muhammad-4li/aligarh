<?php

namespace App\Http\Controllers\Spa\V1\Performance;

use App\Http\Controllers\Controller;
use App\Model\AcademicSession;
use App\Model\Employee;
use App\Model\StaffAppraisal;
use App\Model\Teacher;
use App\OpenApi\Spa\StaffAppraisalInput;
use App\OpenApi\Spa\StaffAppraisalResponse;
use App\OpenApi\Spa\StaffAppraisalsResponse;
use App\OpenApi\Spa\StaffAppraisalUpdateInput;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;

/** Appraisals of teachers and employees in the session the user works in. Nobody can add, change or remove their own. */
class StaffAppraisalController extends Controller
{
    #[OA\Operation\Get(path: '/staff-appraisals', operationId: 'staffAppraisals', summary: "One person's appraisals, newest first, and the points to rate", tags: ['Performance'])]
    #[OA\Parameter\Query(name: 'kind', required: true, schema: new OA\Schema(type: 'string', enum: ['teacher', 'employee']))]
    #[OA\Parameter\Query(name: 'person_id', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StaffAppraisalsResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No such teacher or employee')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate($this->personRules());
        $person = $this->person($data);

        return response()->json(['data' => [
            'person' => ['id' => $person->getKey(), 'name' => $person->name],
            'own' => StaffAppraisal::isAbout($request->user(), $data['kind'], $person->getKey()),
            'points' => collect(StaffAppraisal::POINTS[$data['kind']])->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all(),
            'appraisals' => $this->session($request)->with('creator:id,name')->where(['person_type' => $data['kind'], 'person_id' => $person->getKey()])
                ->orderByDesc('date')->get()->map($this->toApi(...))->all(),
        ]]);
    }

    #[OA\Operation\Post(path: '/staff-appraisals', operationId: 'addStaffAppraisal', summary: 'Appraise a teacher or an employee', description: 'One appraisal a day for each person. Not your own.', tags: ['Performance'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(StaffAppraisalInput::class))]
    #[OA\Response(response: 201, description: 'Added', content: new OA\Schema\Ref(StaffAppraisalResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No such teacher or employee')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->personRules());
        $person = $this->person($data);
        $this->refuseOwn($request, $data['kind'], $person->getKey());

        $appraisal = StaffAppraisal::create([
            ...$this->validated($request, $data['kind'], $person->getKey()),
            'person_type' => $data['kind'], 'person_id' => $person->getKey(),
            'academic_session_id' => $request->user()->academic_session, 'created_by' => $request->user()->id,
        ]);

        return response()->json(['data' => $this->toApi($appraisal)], 201);
    }

    #[OA\Operation\Put(path: '/staff-appraisals/{id}', operationId: 'updateStaffAppraisal', summary: 'Change an appraisal', description: 'Not your own.', tags: ['Performance'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(StaffAppraisalUpdateInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(StaffAppraisalResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No such appraisal in this session')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, int $id): JsonResponse
    {
        $appraisal = $this->session($request)->findOrFail($id);
        $this->refuseOwn($request, $appraisal->person_type, $appraisal->person_id);
        $appraisal->update($this->validated($request, $appraisal->person_type, $appraisal->person_id, $id) + ['updated_by' => $request->user()->id]);

        return response()->json(['data' => $this->toApi($appraisal)]);
    }

    #[OA\Operation\Delete(path: '/staff-appraisals/{id}', operationId: 'deleteStaffAppraisal', summary: 'Remove an appraisal', description: 'Not your own.', tags: ['Performance'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 204, description: 'Removed')]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No such appraisal in this session')]
    public function destroy(Request $request, int $id): Response
    {
        $appraisal = $this->session($request)->findOrFail($id);
        $this->refuseOwn($request, $appraisal->person_type, $appraisal->person_id);
        $appraisal->delete();

        return response()->noContent();
    }

    private function session(Request $request)
    {
        return StaffAppraisal::query()->where('academic_session_id', $request->user()->academic_session);
    }

    private function personRules(): array
    {
        return ['kind' => ['required', Rule::in(array_keys(StaffAppraisal::POINTS))], 'person_id' => ['required', 'integer']];
    }

    private function person(array $data): Model
    {
        $people = $data['kind'] === 'teacher' ? Teacher::query() : Employee::query()->notDeveloper();

        return $people->findOrFail($data['person_id'], ['id', 'name']);
    }

    private function refuseOwn(Request $request, string $kind, int $personId): void
    {
        abort_if(StaffAppraisal::isAbout($request->user(), $kind, $personId), 403, 'You cannot appraise yourself. Ask someone else to do it.');
    }

    private function validated(Request $request, string $kind, int $personId, ?int $ignore = null): array
    {
        $points = array_keys(StaffAppraisal::POINTS[$kind]);
        $rules = [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', Rule::unique('staff_appraisals', 'date')->where('person_type', $kind)->where('person_id', $personId)->ignore($ignore)],
            'ratings' => ['required', 'array:' . implode(',', $points)],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
        foreach ($points as $point) {
            $rules["ratings.{$point}"] = ['required', 'integer', 'between:' . StaffAppraisal::LOWEST . ',' . StaffAppraisal::HIGHEST];
        }
        $data = $request->validate($rules, [
            'date.unique' => 'There is already an appraisal on this day. Change that one instead.',
            'date.before_or_equal' => 'The date cannot be in the future.',
            'ratings.*.required' => 'Rate every point.',
            'ratings.*.between' => 'Ratings go from 1 to 5.',
        ]);
        $session = AcademicSession::query()->find($request->user()->academic_session);
        if (! $session || $data['date'] < $session->getRawOriginal('start') || $data['date'] > $session->getRawOriginal('end')) {
            throw ValidationException::withMessages(['date' => 'Choose a day in the academic session you are working in.']);
        }

        return ['date' => $data['date'], 'ratings' => array_map(intval(...), $data['ratings']), 'comment' => trim((string) ($data['comment'] ?? '')) ?: null];
    }

    private function toApi(StaffAppraisal $appraisal): array
    {
        return [
            'id' => $appraisal->id, 'date' => $appraisal->date, 'ratings' => $appraisal->ratings,
            'average' => round($appraisal->average(), 1), 'comment' => $appraisal->comment, 'by' => $appraisal->creator?->name,
        ];
    }
}
