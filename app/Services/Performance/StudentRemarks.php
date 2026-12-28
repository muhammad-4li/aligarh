<?php

namespace App\Services\Performance;

use Illuminate\Support\Collection;

/**
 * Writes a student's strengths, concerns and suggestions from the figures of StudentFigures, by fixed
 * rules: the same figures always give the same remarks. Texts are in resources/lang/en/performance.php.
 * Each remark has a priority; only the most important few are shown.
 */
final class StudentRemarks
{
    public const MOST = ['strengths' => 3, 'concerns' => 5, 'suggestions' => 4];

    /** Points an exam result or a subject must move before it is worth a remark. */
    private const EXAM_CHANGE = 10;

    private const SUBJECT_RISE = 10;

    private const RATING_HIGH = 4.5;

    private const RATING_LOW = 2.5;

    /** Points between quizzes and exams before the difference is worth a remark. */
    private const EXAM_QUIZ_GAP = 15;

    /** @var array<string, list<array{key: string, priority: int, text: string}>> */
    private array $found;

    public function __construct(private array $settings) {}

    /** @return array{strengths: list<array>, concerns: list<array>, suggestions: list<array>} */
    public function for(array $person): array
    {
        $this->found = ['strengths' => [], 'concerns' => [], 'suggestions' => []];

        $this->overall($person);
        $this->subjects($person);
        $this->exams($person);
        $this->attendance($person);
        $this->quizzes($person);
        $this->reviews($person);
        if ($person['score'] !== null && ! $this->found['suggestions']) {
            $this->suggest('keep_going', 0);
        }

        return collect($this->found)->map(fn (array $remarks, string $type) => collect($remarks)
            ->sortByDesc('priority')->unique('text')->take(self::MOST[$type])
            ->map(fn ($remark) => ['key' => $remark['key'], 'text' => $remark['text']])->values()->all())->all();
    }

    private function overall(array $person): void
    {
        if ($person['band'] === 'excellent') {
            $this->strength('overall', 100, ['score' => $person['score']]);
        }
        if ($person['band'] === 'needs_support') {
            $this->concern('overall', 100, ['score' => $person['score']]);
            $this->suggest('overall', 100);
        }
    }

    private function subjects(array $person): void
    {
        $subjects = collect($person['subjects'])->whereNotNull('score');

        $strong = $subjects->where('status', 'strong')->sortByDesc('score');
        if ($strong->isNotEmpty()) {
            $this->strength('subjects', 90, ['subjects' => $this->withScores($strong->take(3))]);
            if ($strong->first()['score'] >= $this->settings['bands']['excellent']) {
                $this->suggest('stretch', 20, ['subjects' => $this->names($strong->where('score', '>=', $this->settings['bands']['excellent'])->take(2))]);
            }
        }
        $above = $subjects->where('status', '!=', 'strong')->filter(fn ($s) => $s['class_average'] !== null && $s['score'] - $s['class_average'] >= $this->settings['subjects']['below_class']);
        if ($above->isNotEmpty()) {
            $this->strength('above_class', 60, ['subjects' => $this->names($above->sortByDesc('score')->take(3))]);
        }
        foreach ($subjects->filter(fn ($s) => $s['change'] !== null && $s['change'] >= self::SUBJECT_RISE)->sortByDesc('change')->take(1) as $subject) {
            $this->strength('subject_up', 70, $this->move($subject));
        }

        $low = $subjects->filter(fn ($s) => in_array('low', $s['reasons'], true))->sortBy('score');
        if ($low->isNotEmpty()) {
            $this->concern('subject_low', 90, ['subjects' => $this->withScores($low->take(3))]);
            $this->suggest('subject_low', 90, ['subjects' => $this->names($low->take(3))]);
        }
        $fell = $subjects->filter(fn ($s) => $s['change'] !== null && -$s['change'] >= $this->settings['subjects']['drop'])->sortBy('change');
        foreach ($fell->take(2) as $subject) {
            $this->concern('subject_drop', 80, $this->move($subject));
            if (! $low->contains('id', $subject['id'])) {
                $this->suggest('subject_drop', 80, ['subject' => $subject['name']]);
            }
        }
        $below = $subjects->filter(fn ($s) => $s['reasons'] === ['below_class'])->sortBy(fn ($s) => $s['score'] - $s['class_average']);
        foreach ($below->take(2) as $subject) {
            $this->concern('subject_below_class', 60, ['subject' => $subject['name'], 'points' => (int) round($subject['class_average'] - $subject['score'])]);
            $this->suggest('subject_below_class', 60, ['subject' => $subject['name']]);
        }
    }

    private function exams(array $person): void
    {
        $exams = collect($person['exams']);
        $missed = $exams->where('absent', true);
        if ($missed->isNotEmpty()) {
            $this->concern('exam_missed', 95, ['exams' => $this->names($missed)]);
        }
        $papers = false;
        foreach ($exams->where('absent', false) as $exam) {
            $absent = collect($person['subjects'])->filter(fn ($s) => collect($s['marks'])->contains(fn ($mark) => $mark['exam_id'] === $exam['id'] && $mark['absent']));
            if ($absent->isNotEmpty()) {
                $papers = true;
                $this->concern('subject_absent', 92, ['subjects' => $this->names($absent), 'exam' => $exam['name']]);
            }
        }
        if ($missed->isNotEmpty() || $papers) {
            $this->suggest('exam_missed', 85);
        }

        $sat = $exams->where('absent', false)->values();
        if ($sat->count() > 1) {
            [$before, $now] = [$sat[$sat->count() - 2]['percent'], $sat->last()['percent']];
            $move = ['before' => $this->number($before), 'now' => $this->number($now)];
            if ($now - $before >= self::EXAM_CHANGE) {
                $this->strength('exams_up', 80, $move);
            } elseif ($before - $now >= self::EXAM_CHANGE) {
                $this->concern('exams_down', 88, $move);
            }
        }
    }

    private function attendance(array $person): void
    {
        $attendance = $person['attendance'];
        if (! $attendance || $attendance['percent'] === null) {
            return;
        }
        if ($attendance['percent'] >= $this->settings['attendance']['good']) {
            $this->strength('attendance', 50, ['percent' => $this->number($attendance['percent'])]);
        }
        if ($attendance['percent'] < $this->settings['attendance']['low']) {
            $leave = $attendance['leave'] > $attendance['absent'];
            $this->concern($leave ? 'attendance_leave' : 'attendance', 86, [
                'percent' => $this->number($attendance['percent']),
                'days' => $attendance['absent'] ? trans_choice('performance.student.days', $attendance['absent']) : __('performance.student.days_none'),
            ]);
            $this->suggest('attendance', 86);
        }
    }

    private function quizzes(array $person): void
    {
        ['taken' => $taken, 'missed' => $missed] = $person['quizzes'];
        if ($missed >= 2 && $missed / ($taken + $missed) >= 0.25) {
            $this->concern('quizzes_missed', 55, ['missed' => $missed, 'total' => $taken + $missed]);
            $this->suggest('quizzes_missed', 55);
        }
        ['exams' => $exams, 'quizzes' => $quizzes] = $person['parts'];
        if ($exams !== null && $quizzes !== null && abs($exams - $quizzes) >= self::EXAM_QUIZ_GAP) {
            $this->suggest($quizzes > $exams ? 'exam_practice' : 'quiz_practice', 40, ['exams' => $this->number($exams), 'quizzes' => $this->number($quizzes)]);
        }
    }

    private function reviews(array $person): void
    {
        $points = collect($person['reviews']['points'] ?? []);
        $high = $points->where('average', '>=', self::RATING_HIGH)->sortByDesc('average');
        if ($high->isNotEmpty()) {
            $this->strength('reviews', 40, ['points' => $this->join($high->take(3)->pluck('label')->map(fn ($label) => strtolower($label)))]);
        }
        $low = $points->where('average', '<=', self::RATING_LOW)->sortBy('average');
        if ($low->isNotEmpty()) {
            $this->concern('reviews', 70, ['points' => $this->join($low->take(3)->pluck('label')->map(fn ($label) => strtolower($label)))]);
            foreach ($low->take(2) as $point) {
                $this->suggest($point['key'], 70);
            }
        }
    }

    private function strength(string $key, int $priority, array $values = []): void
    {
        $this->add('strengths', 'strength', $key, $priority, $values);
    }

    private function concern(string $key, int $priority, array $values = []): void
    {
        $this->add('concerns', 'concern', $key, $priority, $values);
    }

    private function suggest(string $key, int $priority, array $values = []): void
    {
        $this->add('suggestions', 'suggestion', $key, $priority, $values);
    }

    private function add(string $list, string $type, string $key, int $priority, array $values): void
    {
        $this->found[$list][] = ['key' => $key, 'priority' => $priority, 'text' => __("performance.student.{$type}.{$key}", $values)];
    }

    /** What the subject's last two exams were, for "from 72% to 54%". */
    private function move(array $subject): array
    {
        $sat = collect($subject['marks'])->where('absent', false)->values();

        return ['subject' => $subject['name'], 'before' => $this->number($sat[$sat->count() - 2]['percent']), 'now' => $this->number($sat->last()['percent'])];
    }

    private function withScores(Collection $subjects): string
    {
        return $this->join($subjects->map(fn ($subject) => "{$subject['name']} ({$subject['score']}%)"));
    }

    private function names(Collection $rows): string
    {
        return $this->join($rows->pluck('name'));
    }

    private function join(Collection $words): string
    {
        $words = $words->values();
        if ($words->count() < 2) {
            return (string) $words->first();
        }

        return __('performance.and', ['list' => $words->slice(0, -1)->implode(', '), 'last' => $words->last()]);
    }

    private function number(float $percent): string
    {
        return (string) (int) round($percent);
    }
}
