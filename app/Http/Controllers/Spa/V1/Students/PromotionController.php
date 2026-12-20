<?php

namespace App\Http\Controllers\Spa\V1\Students;

use App\Http\Controllers\Controller;
use App\Model\AcademicSession;
use App\Model\AcademicSessionHistory;
use App\Model\Section;
use App\Model\Student;
use App\OpenApi\Spa\PromotionInput;
use App\OpenApi\Spa\PromotionListResponse;
use App\OpenApi\Spa\PromotionResultResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;

/**
 * Moving students into a new session (D32): each studying student of a class goes to the class and
 * section chosen for them (the next class, or the same one to repeat the year), and the move is
 * recorded in the session history, as the classic promotions screen does. Following D15 the GR number
 * stays as it is (the classic screen rewrote it from the new class). A student already moved into
 * the new session is not moved twice.
 */
class PromotionController extends Controller
{
    #[OA\Operation\Get(path: '/promotions/students', operationId: 'promotionStudents', summary: 'Studying students of a class in a session, ready to move', tags: ['Students'])]
    #[OA\Parameter\Query(name: 'from_session', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'from_class', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'to_session', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(PromotionListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function students(Request $request): JsonResponse
    {
        $data = $this->sessions($request, [
            'from_class' => ['required', 'integer', Rule::exists('classes', 'id')],
        ]);
        $moved = AcademicSessionHistory::query()->where('academic_session_id', $data['to_session'])->pluck('class_id', 'student_id');
        $students = Student::query()->active()->with('Section:id,name')
            ->where(['class_id' => $data['from_class'], 'session_id' => $data['from_session']])
            ->orderBy('name')->get(['id', 'name', 'gr_no', 'father_name', 'section_id']);

        return response()->json(['data' => $students->map(fn (Student $student) => [
            'id' => $student->id,
            'name' => $student->name,
            'gr_no' => $student->gr_no,
            'father_name' => $student->father_name,
            'section' => $student->Section ? ['id' => $student->Section->id, 'name' => $student->Section->name] : null,
            'moved' => $moved->has($student->id),
        ])->values()]);
    }

    #[OA\Operation\Post(path: '/promotions', operationId: 'promoteStudents', summary: 'Move students into a new session', tags: ['Students'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(PromotionInput::class))]
    #[OA\Response(response: 200, description: 'Moved', content: new OA\Schema\Ref(PromotionResultResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $data = $this->sessions($request, [
            'from_class' => ['required', 'integer', Rule::exists('classes', 'id')],
            'moves' => ['required', 'array', 'min:1', 'max:500'],
            'moves.*.student_id' => ['required', 'integer', 'distinct'],
            'moves.*.section_id' => ['required', 'integer', Rule::exists('sections', 'id')],
        ], ['moves.required' => 'Tick at least one student.']);

        $students = Student::query()->active()->where(['class_id' => $data['from_class'], 'session_id' => $data['from_session']])
            ->whereIn('id', array_column($data['moves'], 'student_id'))->get()->keyBy('id');
        $sections = Section::query()->whereIn('id', array_column($data['moves'], 'section_id'))->get()->keyBy('id');
        $moved = AcademicSessionHistory::query()->where('academic_session_id', $data['to_session'])->pluck('student_id')->flip();
        foreach ($data['moves'] as $index => $move) {
            if (! $students->has($move['student_id'])) {
                throw ValidationException::withMessages(["moves.{$index}.student_id" => 'This student is not studying in the chosen class and session.']);
            }
            if ($moved->has($move['student_id'])) {
                throw ValidationException::withMessages(["moves.{$index}.student_id" => "{$students[$move['student_id']]->name} is already in the new session."]);
            }
        }

        DB::transaction(function () use ($data, $students, $sections, $request) {
            foreach ($data['moves'] as $move) {
                $student = $students[$move['student_id']];
                $section = $sections[$move['section_id']];
                $student->forceFill(['class_id' => $section->class_id, 'section_id' => $section->id, 'session_id' => $data['to_session']])->save();
                AcademicSessionHistory::query()->firstOrCreate(
                    ['student_id' => $student->id, 'academic_session_id' => $data['to_session']],
                    ['class_id' => $section->class_id, 'created_by' => $request->user()->id],
                );
            }
        });

        return response()->json(['data' => ['moved' => count($data['moves'])]]);
    }

    private function sessions(Request $request, array $rules, array $messages = []): array
    {
        $allowed = AcademicSession::query()->userAllowSession()->pluck('id')->all();
        $data = validator($request->all(), [
            'from_session' => ['required', 'integer', Rule::in($allowed)],
            'to_session' => ['required', 'integer', 'different:from_session', Rule::in($allowed)],
        ] + $rules, $messages + ['to_session.different' => 'Choose a different session to move into.', 'from_session.in' => 'You may not use this session.', 'to_session.in' => 'You may not use this session.'])->validate();

        return $data;
    }
}
