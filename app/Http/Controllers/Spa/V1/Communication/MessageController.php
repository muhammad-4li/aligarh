<?php

namespace App\Http\Controllers\Spa\V1\Communication;

use App\Http\Controllers\Controller;
use App\Jobs\SendMsgJob;
use App\Model\Employee;
use App\Model\Guardian;
use App\Model\NotificationsSetting;
use App\Model\Student;
use App\Model\Teacher;
use App\OpenApi\Spa\MessageInput;
use App\OpenApi\Spa\MessagePreviewResponse;
use App\OpenApi\Spa\MessageSentResponse;
use App\OpenApi\Spa\MessageSetupResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;

/**
 * Messages to families and staff (D31), as the classic "Messages" screen sends them: each person gets
 * the message with their own details filled in ({student_name} and so on), by the channels turned on
 * in the school's settings (SMS, email). A student's message goes to their guardian. Only students who
 * are studying are messaged (B37). People with neither a phone nor an email are left out and counted.
 */
class MessageController extends Controller
{
    public const TOKENS = [
        'students' => ['student_name', 'class_name', 'section_name', 'father_name', 'gr_no', 'gender', 'address'],
        'guardians' => ['guardian_name', 'phone', 'email', 'address', 'profession', 'income'],
        'teachers' => ['teacher_name', 'subject', 'qualification', 'gender', 'phone', 'address'],
        'employees' => ['employee_name', 'role', 'qualification', 'gender', 'phone', 'email', 'address'],
    ];

    #[OA\Operation\Get(path: '/messages/setup', operationId: 'messageSetup', summary: 'Which channels are on and the details each kind of message can fill in', tags: ['Communication'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(MessageSetupResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function setup(): JsonResponse
    {
        $settings = NotificationsSetting::query()->where('name', 'send_msg')->first();

        return response()->json(['data' => [
            'channels' => ['sms' => (bool) ($settings->sms ?? false), 'mail' => (bool) ($settings->mail ?? false), 'whatsapp' => false],
            'tokens' => self::TOKENS,
        ]]);
    }

    #[OA\Operation\Post(path: '/messages/preview', operationId: 'previewMessage', summary: 'How many people a message reaches, and how it reads for the first of them', description: 'Sends nothing.', tags: ['Communication'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(MessageInput::class))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(MessagePreviewResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function preview(Request $request): JsonResponse
    {
        [$data, $people] = $this->recipients($request, false);
        $reachable = $people->filter(fn (array $person) => $person['phone'] || $person['email']);
        $first = $reachable->first();

        return response()->json(['data' => [
            'recipients' => $reachable->count(),
            'without_contact' => $people->count() - $reachable->count(),
            'sample' => $first ? ['name' => $first['name'], 'message' => $this->fill($data['message'] ?? '', $first['tokens'])] : null,
        ]]);
    }

    #[OA\Operation\Post(path: '/messages', operationId: 'sendMessage', summary: 'Send a message', description: 'Each person gets the message with their own details filled in, by the channels that are on.', tags: ['Communication'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(MessageInput::class))]
    #[OA\Response(response: 202, description: 'Queued', content: new OA\Schema\Ref(MessageSentResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function send(Request $request): JsonResponse
    {
        [$data, $people] = $this->recipients($request, true);
        $settings = NotificationsSetting::query()->where('name', 'send_msg')->first();
        if (! ($settings->sms ?? false) && ! ($settings->mail ?? false)) {
            throw ValidationException::withMessages(['message' => 'No way of sending is turned on. Turn on SMS or email for messages in System settings first.']);
        }
        $reachable = $people->filter(fn (array $person) => $person['phone'] || $person['email']);
        if ($reachable->isEmpty()) {
            throw ValidationException::withMessages(['audience' => 'None of these people has a phone number or email saved.']);
        }

        foreach ($reachable as $person) {
            SendMsgJob::dispatch($person['email'], $person['phone'], $person['phone'], $this->fill($data['message'], $person['tokens']));
        }

        return response()->json(['data' => ['queued' => $reachable->count(), 'without_contact' => $people->count() - $reachable->count()]], 202);
    }

    /** @return array{0: array, 1: Collection<int, array{name: string, phone: ?string, email: ?string, tokens: array}>} */
    private function recipients(Request $request, bool $sending): array
    {
        $data = $request->validate([
            'audience' => ['required', Rule::in(array_keys(self::TOKENS))],
            'class_id' => ['nullable', 'integer', Rule::exists('classes', 'id')],
            'person_id' => ['nullable', 'integer'],
            'message' => [$sending ? 'required' : 'nullable', 'string', 'max:2000'],
        ], ['message.required' => 'Write the message.', 'audience.in' => 'Choose who gets the message.']);
        $id = $data['person_id'] ?? null;

        $people = match ($data['audience']) {
            'students' => $this->students($data['class_id'] ?? null, $id),
            'guardians' => Guardian::query()->when($id, fn ($q) => $q->whereKey($id))->orderBy('name')->get()->map(fn (Guardian $g) => $this->person($g->name, $g->phone, $g->email, [
                'guardian_name' => $g->name, 'email' => $g->email, 'phone' => $g->phone, 'address' => $g->address, 'profession' => $g->profession, 'income' => $g->income,
            ])),
            'teachers' => Teacher::query()->when($id, fn ($q) => $q->whereKey($id))->orderBy('name')->get()->map(fn (Teacher $t) => $this->person($t->name, $t->phone, $t->email, [
                'teacher_name' => $t->name, 'qualification' => $t->qualification, 'gender' => $t->gender, 'address' => $t->address, 'phone' => $t->phone, 'subject' => $t->subject,
            ])),
            'employees' => Employee::query()->notDeveloper()->when($id, fn ($q) => $q->whereKey($id))->orderBy('name')->get()->map(fn (Employee $e) => $this->person($e->name, $e->phone, $e->email, [
                'employee_name' => $e->name, 'qualification' => $e->qualification, 'gender' => $e->gender, 'address' => $e->address, 'email' => $e->email, 'role' => $e->role, 'phone' => $e->phone,
            ])),
        };
        if ($id && $people->isEmpty()) {
            throw ValidationException::withMessages(['person_id' => 'This person could not be found.']);
        }

        return [$data, $people->values()];
    }

    private function students(?int $classId, ?int $studentId): Collection
    {
        if (! $classId && ! $studentId) {
            throw ValidationException::withMessages(['class_id' => 'Choose a class or a student.']);
        }

        return Student::query()->active()
            ->with(['Guardian:id,email,phone', 'StdClass:id,name', 'section:id,name'])
            ->when($studentId, fn ($q) => $q->whereKey($studentId), fn ($q) => $q->where('class_id', $classId))
            ->orderBy('name')->get()
            ->map(fn (Student $s) => $this->person($s->name, $s->Guardian?->phone, $s->Guardian?->email, [
                'student_name' => $s->name, 'class_name' => $s->StdClass?->name, 'section_name' => $s->section?->name,
                'father_name' => $s->father_name, 'address' => $s->address, 'gender' => $s->gender, 'gr_no' => $s->gr_no,
            ]));
    }

    private function person(?string $name, ?string $phone, ?string $email, array $tokens): array
    {
        return ['name' => (string) $name, 'phone' => trim((string) $phone) ?: null, 'email' => trim((string) $email) ?: null, 'tokens' => $tokens];
    }

    private function fill(string $message, array $tokens): string
    {
        foreach ($tokens as $key => $value) {
            $message = str_replace('{' . $key . '}', (string) ($value ?? ''), $message);
        }

        return $message;
    }
}
