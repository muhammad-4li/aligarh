<?php

namespace App\Services\Performance;

/** The teacher and employee reports, put together from StaffFigures. */
class StaffReports
{
    private StaffRemarks $remarks;

    public function __construct(private PerformanceSettings $settings, private StaffFigures $figures)
    {
        $this->remarks = new StaffRemarks($settings->all());
    }

    /** One person, or null when there is no such teacher or employee. */
    public function person(string $kind, Period $period, int $id): ?array
    {
        $person = $this->figures->people($kind, $period, $id)[0] ?? null;

        return $person ? $this->header($period) + ['staff' => $person + ['remarks' => $this->remarks->for($person)]] : null;
    }

    /** All teachers or all employees side by side. */
    public function overview(string $kind, Period $period): array
    {
        $people = collect($this->figures->people($kind, $period));

        return $this->header($period) + [
            'kind' => $kind,
            'people' => $people->map(fn ($row) => [
                'person' => $row['person'], 'score' => $row['score'], 'band' => $row['band'], 'parts' => $row['parts'],
                'absent' => $row['attendance']['absent'] ?? null, 'leave' => $row['attendance']['leave'] ?? null,
                'periods' => $row['teaching']['periods'] ?? null, 'average' => $row['teaching']['average'] ?? null,
                'others' => $row['teaching']['others'] ?? null, 'pass_rate' => $row['teaching']['pass_rate'] ?? null,
            ])->all(),
            'bands' => collect(Scores::BANDS)->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'count' => $people->where('band', $key)->count()])->values()->all(),
            'average' => StudentFigures::mean($people->pluck('score')),
            'attendance' => AttendanceCounts::total($people->pluck('attendance')->filter())['percent'],
            'appraised' => $people->whereNotNull('appraisal')->count(),
        ];
    }

    private function header(Period $period): array
    {
        return ['period' => $period->toApi(), 'rules' => $this->settings->rules()];
    }
}
