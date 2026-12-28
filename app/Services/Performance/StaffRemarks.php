<?php

namespace App\Services\Performance;

/** Writes a teacher's or an employee's strengths, concerns and suggestions from the figures of StaffFigures. */
final class StaffRemarks extends Remarks
{
    protected const TEXTS = 'staff';

    private const RATING_HIGH = 4.5;

    private const RATING_LOW = 2.5;

    /** Points out of 5 the appraisal must fall before it is worth a remark. */
    private const APPRAISAL_DROP = 0.5;

    /** Points between a subject and the same class's other subjects before it is worth a remark. */
    private const RESULTS_GAP = 8;

    private const RESULTS_CHANGE = 10;

    protected function look(array $person): void
    {
        if ($person['band'] === 'excellent') {
            $this->strength('overall', 100, ['score' => $person['score']]);
        }
        if ($person['band'] === 'needs_support') {
            $this->concern('overall', 100, ['score' => $person['score']]);
            $this->suggest('overall', 100);
        }
        $this->appraisal($person['appraisal']);
        $this->attendance($person['attendance']);
        $this->results(collect($person['teaching']['subjects'] ?? []));
        $this->records($person['records']);
    }

    private function appraisal(?array $appraisal): void
    {
        if (! $appraisal) {
            $this->suggest('appraise', 30);

            return;
        }
        $points = collect($appraisal['points']);
        $labels = fn ($rows) => $this->join($rows->take(3)->pluck('label')->map(fn ($label) => strtolower($label)));
        $high = $points->where('average', '>=', self::RATING_HIGH)->sortByDesc('average');
        if ($high->isNotEmpty()) {
            $this->strength('appraisal', 80, ['points' => $labels($high)]);
        }
        $low = $points->where('average', '<=', self::RATING_LOW)->sortBy('average');
        if ($low->isNotEmpty()) {
            $this->concern('appraisal', 90, ['points' => $labels($low)]);
            foreach ($low->take(2) as $point) {
                $this->suggest($point['key'], 85);
            }
        }
        $history = $appraisal['history'];
        if (count($history) > 1) {
            [$before, $now] = array_column(array_slice($history, -2), 'average');
            if ($before - $now >= self::APPRAISAL_DROP) {
                $this->concern('appraisal_down', 82, ['before' => number_format($before, 1), 'now' => number_format($now, 1)]);
                $this->suggest('appraisal_down', 82);
            }
        }
    }

    private function attendance(?array $attendance): void
    {
        if (! $attendance || $attendance['percent'] === null) {
            return;
        }
        if ($attendance['percent'] >= $this->settings['attendance']['good']) {
            $this->strength('attendance', 60, ['percent' => $this->number($attendance['percent'])]);
        }
        if ($attendance['percent'] < $this->settings['attendance']['low']) {
            $this->concern($attendance['leave'] > $attendance['absent'] ? 'attendance_leave' : 'attendance', 88, [
                'percent' => $this->number($attendance['percent']),
                'days' => $attendance['absent'] ? trans_choice('performance.staff.days', $attendance['absent']) : __('performance.staff.days_none'),
            ]);
            $this->suggest('attendance', 88);
        }
    }

    private function results($subjects): void
    {
        $name = fn ($row) => "{$row['name']} ({$row['class']})";
        $gap = fn ($row) => $row['average'] - $row['others'];
        $compared = $subjects->whereNotNull('others');

        $above = $compared->filter(fn ($row) => $gap($row) >= self::RESULTS_GAP)->sortByDesc($gap)->take(3);
        if ($above->isNotEmpty()) {
            $this->strength('results_above', 75, ['subjects' => $this->join($above->map($name))]);
            $this->suggest('share', 20, ['subjects' => $this->join($above->take(2)->map($name))]);
        }
        $below = $compared->filter(fn ($row) => -$gap($row) >= self::RESULTS_GAP)->sortBy($gap)->take(3);
        if ($below->isNotEmpty()) {
            $this->concern('results_below', 78, ['subjects' => $this->join($below->map($name))]);
            $this->suggest('results_below', 78, ['subjects' => $this->join($below->take(2)->map($name))]);
        }

        $moved = $subjects->whereNotNull('before')->sortBy(fn ($row) => $row['now'] - $row['before']);
        $values = fn ($row) => ['subject' => $name($row), 'before' => $this->number($row['before']), 'now' => $this->number($row['now'])];
        $down = $moved->first();
        if ($down && $down['before'] - $down['now'] >= self::RESULTS_CHANGE) {
            $this->concern('results_down', 70, $values($down));
            $this->suggest('results_down', 70, ['subject' => $name($down)]);
        }
        $up = $moved->last();
        if ($up && $up['now'] - $up['before'] >= self::RESULTS_CHANGE) {
            $this->strength('results_up', 70, $values($up));
        }
    }

    private function records(?array $records): void
    {
        if (! $records || $records['percent'] === null) {
            return;
        }
        if ($records['percent'] >= 100 && $records['marks']) {
            $this->strength('records', 50);
        }
        if ($missing = $records['marks']['missing'] ?? []) {
            $this->concern('marks', 76, ['papers' => $this->few(array_map(fn ($paper) => __('performance.staff.paper', $paper), $missing))]);
            $this->suggest('marks', 76);
        }
        if ($records['reviews'] && $records['reviews']['done'] / $records['reviews']['expected'] < 0.8) {
            $this->concern('reviews', 55, $records['reviews']);
            $this->suggest('reviews', 55);
        }
        if ($missing = $records['quizzes']['missing'] ?? []) {
            $this->concern('quizzes', 45, ['subjects' => $this->few($missing)]);
            $this->suggest('quizzes', 45);
        }
    }

    /** Three names at most, then how many more. */
    private function few(array $names): string
    {
        return count($names) <= 3 ? $this->join(collect($names))
            : __('performance.staff.more', ['list' => implode(', ', array_slice($names, 0, 3)), 'count' => count($names) - 3]);
    }
}
