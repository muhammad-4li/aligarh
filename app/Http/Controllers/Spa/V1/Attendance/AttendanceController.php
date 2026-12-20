<?php

namespace App\Http\Controllers\Spa\V1\Attendance;

use App\Http\Controllers\Controller;
use App\Jobs\SendAttendanceJob;
use App\Model\AcademicSession;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Daily attendance and the monthly sheet, shared by students, teachers and employees.
 *
 * Rules (same as the classic screens unless noted):
 *  - The day must be in the user's academic session. New: it cannot be in the future.
 *  - Students' attendance is not taken on Saturday or Sunday (the classic screen refused weekends too).
 *  - Someone with a leave on that day gets the leave linked to their record; "leave" is shown for
 *    a record marked absent that has a leave.
 *  - A message (the school's attendance notification) goes out when someone is first marked present,
 *    as its wording says. The classic screens sent it for absent people too (B31).
 */
abstract class AttendanceController extends Controller
{
    /** @return class-string<Model> The attendance record model. */
    abstract protected function recordModel(): string;

    /** Column on the record that points to the person, e.g. student_id. */
    abstract protected function personKey(): string;

    /** Notification setting name, e.g. student_attendance. */
    abstract protected function notification(): string;

    /** People to take attendance for on $date (or in the month from $date to $until). */
    abstract protected function roster(Request $request, string $date, ?string $until = null): Builder;

    /** Extra query rules, e.g. the class for students. */
    protected function rosterRules(): array { return []; }

    protected function closedOnWeekends(): bool { return false; }

    /** The line under a person's name: GR number, subject or job. */
    abstract protected function detail(Model $person): ?string;

    protected function photoUrl(Model $person): ?string { return null; }

    /** [name, email, phone] for the notification. */
    abstract protected function contact(Model $person): array;

    public function sheet(Request $request): JsonResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d'], ...$this->rosterRules()]);
        $date = $this->checkDay($request, $data['date']);

        return response()->json(['data' => $this->sheetFor($request, $date)]);
    }

    public function save(Request $request): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            ...$this->rosterRules(),
            'records' => ['required', 'array', 'max:2000'],
            'records.*.id' => ['required', 'integer', 'distinct'],
            'records.*.status' => ['present', 'nullable', 'in:present,absent,leave'],
        ]);
        $date = $this->checkDay($request, $data['date']);

        $people = $this->roster($request, $date)->get()->keyBy(fn ($person) => $person->getKey());
        $records = $this->records($people->keys()->all(), $date, $date)->keyBy($this->personKey());
        $notify = [];

        foreach ($data['records'] as $index => $row) {
            $person = $people->get($row['id']);
            if (! $person) {
                throw ValidationException::withMessages(["records.{$index}.id" => 'This person is not on the attendance list for this day.']);
            }
            if ($row['status'] === 'leave' && ! $person->leaveOnDate) {
                throw ValidationException::withMessages(["records.{$index}.status" => "{$person->name} has no leave on this day. Add the leave first."]);
            }
        }

        DB::transaction(function () use ($data, $people, $records, $date, $request, &$notify) {
            foreach ($data['records'] as $row) {
                $person = $people->get($row['id']);
                $record = $records->get($row['id']);

                if ($row['status'] === null) {
                    $record?->delete();
                    continue;
                }

                $isNew = ! $record;
                $record ??= new ($this->recordModel())();
                $record->forceFill([
                    $this->personKey() => $person->getKey(),
                    'date' => $date,
                    'status' => $row['status'] === 'present' ? 1 : 0,
                    'leave_id' => $person->leaveOnDate?->id,
                ]);
                if ($isNew) {
                    $record->user_id = $request->user()->id;
                }
                $record->save();

                if ($isNew && $row['status'] === 'present') {
                    $notify[] = $person;
                }
            }
        });

        foreach ($notify as $person) {
            [$name, $email, $phone] = $this->contact($person);
            SendAttendanceJob::dispatch($this->notification(), $name, $email, $phone, $phone);
        }

        return response()->json(['data' => $this->sheetFor($request, $date)]);
    }

    public function report(Request $request): JsonResponse
    {
        $data = $request->validate(['month' => ['required', 'date_format:Y-m'], ...$this->rosterRules()]);
        $start = Carbon::createFromFormat('Y-m-d', $data['month'] . '-01')->startOfDay();
        $end = $start->copy()->endOfMonth();
        [$sessionStart, $sessionEnd] = $this->session($request);

        if ($end->toDateString() < $sessionStart || $start->toDateString() > $sessionEnd) {
            throw ValidationException::withMessages(['month' => 'Choose a month in the academic session you are working in.']);
        }

        $days = collect(CarbonPeriod::create($start, $end))->map(fn (Carbon $day) => [
            'day' => $day->day,
            'date' => $day->toDateString(),
            'weekend' => $day->isWeekend(),
        ])->values();

        $people = $this->roster($request, $start->toDateString(), $end->toDateString())->get();
        $records = $this->records($people->map->getKey()->all(), $start->toDateString(), $end->toDateString())
            ->groupBy($this->personKey());

        return response()->json(['data' => [
            'month' => $data['month'],
            'days' => $days,
            'people' => $people->map(function (Model $person) use ($records) {
                $marks = [];
                foreach ($records->get($person->getKey(), []) as $record) {
                    $marks[(int) substr($record->getRawOriginal('date'), 8, 2)] = $this->status($record);
                }
                ksort($marks);
                $counts = array_count_values($marks);

                return [
                    'id' => $person->getKey(),
                    'name' => $person->name,
                    'detail' => $this->detail($person),
                    'marks' => (object) array_map(fn ($status) => $status, $marks),
                    'present' => $counts['present'] ?? 0,
                    'absent' => $counts['absent'] ?? 0,
                    'leave' => $counts['leave'] ?? 0,
                ];
            })->values(),
        ]]);
    }

    /** The day's list: everyone on the roster with their mark and any leave. */
    protected function sheetFor(Request $request, string $date): array
    {
        $people = $this->roster($request, $date)->get();
        $records = $this->records($people->map->getKey()->all(), $date, $date)->keyBy($this->personKey());

        return [
            'date' => $date,
            'people' => $people->map(function (Model $person) use ($records) {
                $record = $records->get($person->getKey());
                $leave = $person->leaveOnDate;

                return [
                    'id' => $person->getKey(),
                    'name' => $person->name,
                    'detail' => $this->detail($person),
                    'photo_url' => $this->photoUrl($person),
                    'status' => $record ? $this->status($record) : null,
                    'leave' => $leave ? [
                        'id' => $leave->id,
                        'from_date' => $leave->from_date,
                        'to_date' => $leave->to_date,
                        'remarks' => $leave->remarks ?: null,
                    ] : null,
                ];
            })->values()->all(),
        ];
    }

    protected function status(Model $record): string
    {
        if ($record->status) {
            return 'present';
        }

        return $record->leave_id ? 'leave' : 'absent';
    }

    protected function records(array $ids, string $from, string $to): Collection
    {
        return ($this->recordModel())::query()
            ->whereIn($this->personKey(), $ids ?: [0])
            ->whereBetween('date', [$from, $to])
            ->orderBy('date')
            ->orderBy('id')
            ->get();
    }

    /** @return array{0: string, 1: string} The start and end (Y-m-d) of the user's academic session. */
    protected function session(Request $request): array
    {
        $session = AcademicSession::query()->find($request->user()->academic_session);
        if (! $session) {
            throw ValidationException::withMessages(['date' => 'Choose the academic session you are working in first.']);
        }

        return [$session->getRawOriginal('start'), $session->getRawOriginal('end')];
    }

    /** Refuses a day attendance cannot be taken for; returns it as Y-m-d. */
    protected function checkDay(Request $request, string $date): string
    {
        [$start, $end] = $this->session($request);
        $day = Carbon::createFromFormat('Y-m-d', $date);

        if ($date < $start || $date > $end) {
            throw ValidationException::withMessages(['date' => 'Choose a day in the academic session you are working in.']);
        }
        if ($date > now()->toDateString()) {
            throw ValidationException::withMessages(['date' => 'Attendance cannot be taken for a day that has not come yet.']);
        }
        if ($this->closedOnWeekends() && $day->isWeekend()) {
            throw ValidationException::withMessages(['date' => 'The school is closed on Saturday and Sunday, so no attendance is taken.']);
        }

        return $date;
    }
}
