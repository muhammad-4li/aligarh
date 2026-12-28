<?php

namespace App\Services\Performance;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Days present, absent and on leave, counted by the database. As on the month sheet: absent with a leave is
 * leave, and when a day was marked twice the last mark counts.
 */
final class AttendanceCounts
{
    private const TABLES = [
        'student' => ['student_attendances', 'student_id'],
        'teacher' => ['teacher_attendances', 'teacher_id'],
        'employee' => ['employee_attendances', 'employee_id'],
    ];

    /** The marks that count, as `marks`, with `present`, `absent` and `on_leave` summed. Add groups and joins. */
    public function query(string $kind, string $from, string $to, ?array $ids = null): Builder
    {
        [$table, $key] = self::TABLES[$kind];
        $last = DB::table($table)->whereBetween('date', [$from, $to])
            ->when($ids !== null, fn ($query) => $query->whereIntegerInRaw($key, $ids ?: [0]))
            ->groupBy($key, 'date')->selectRaw('max(id) as id');

        return DB::table("{$table} as marks")->joinSub($last, 'last', 'last.id', '=', 'marks.id')
            ->selectRaw('sum(marks.status = 1) as present')
            ->selectRaw('sum(marks.status = 0 and coalesce(marks.leave_id, 0) = 0) as absent')
            ->selectRaw('sum(marks.status = 0 and coalesce(marks.leave_id, 0) <> 0) as on_leave');
    }

    /** @return array<int, array> Each person's totals with their months, by id. */
    public function perPerson(string $kind, string $from, string $to, ?array $ids = null): array
    {
        $key = 'marks.' . self::TABLES[$kind][1];
        $people = [];
        $rows = $this->query($kind, $from, $to, $ids)
            ->selectRaw("{$key} as person, date_format(marks.date, '%Y-%m') as month")
            ->groupByRaw("{$key}, date_format(marks.date, '%Y-%m')")->orderBy('month')->get();
        foreach ($rows as $row) {
            $people[$row->person][] = ['month' => $row->month] + self::toApi($row);
        }

        return array_map(fn (array $months) => self::total($months) + ['months' => $months], $people);
    }

    /** @return array{present: int, absent: int, leave: int, days: int, percent: ?float} */
    public static function toApi(object $row): array
    {
        return self::counts((int) $row->present, (int) $row->absent, (int) $row->on_leave);
    }

    /** @param iterable<array{present: int, absent: int, leave: int}> $rows */
    public static function total(iterable $rows): array
    {
        $rows = collect($rows);

        return self::counts($rows->sum('present'), $rows->sum('absent'), $rows->sum('leave'));
    }

    private static function counts(int $present, int $absent, int $leave): array
    {
        $days = $present + $absent + $leave;

        return ['present' => $present, 'absent' => $absent, 'leave' => $leave, 'days' => $days, 'percent' => $days ? round($present / $days * 100, 1) : null];
    }
}
