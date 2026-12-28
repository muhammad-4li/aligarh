<?php

namespace App\Services\Performance;

use App\Model\AcademicSession;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** The days a report covers: within the academic session the user works in, and up to today unless asked. */
final class Period
{
    private function __construct(
        public readonly int $sessionId,
        public readonly string $sessionTitle,
        public readonly string $from,
        public readonly string $to,
    ) {}

    /** Reads the optional `from` and `to` of the request. */
    public static function fromRequest(Request $request): self
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $session = AcademicSession::query()->find($request->user()->academic_session);
        if (! $session) {
            throw ValidationException::withMessages(['from' => 'Choose the academic session you are working in first.']);
        }
        [$start, $end] = [$session->getRawOriginal('start'), $session->getRawOriginal('end')];
        $from = $data['from'] ?? $start;
        $to = $data['to'] ?? max($from, min($end, now()->toDateString()));

        if ($from < $start || $to > $end) {
            throw ValidationException::withMessages(['from' => 'Choose days in the academic session you are working in.']);
        }
        if ($from > $to) {
            throw ValidationException::withMessages(['to' => 'The last day is before the first day.']);
        }

        return new self((int) $session->id, (string) $session->title, $from, $to);
    }

    public function toApi(): array
    {
        return ['session' => $this->sessionTitle, 'from' => $this->from, 'to' => $this->to];
    }
}
