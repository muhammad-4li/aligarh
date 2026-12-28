<?php

namespace App\Services\Performance;

/** The scoring rules: weights, bands, and when a subject is strong or needs work. No database here. */
final class Scores
{
    public const BANDS = [
        'excellent' => 'Excellent',
        'good' => 'Good',
        'satisfactory' => 'Satisfactory',
        'needs_support' => 'Needs support',
    ];

    public function __construct(private array $settings) {}

    /**
     * The average of the parts that have a value, by their weights.
     *
     * @param array<string, ?float> $parts In percent; null when there is no data.
     * @param array<string, int|float> $weights
     */
    public function weighted(array $parts, array $weights): ?float
    {
        $sum = 0.0;
        $weight = 0.0;
        foreach ($weights as $key => $share) {
            if (isset($parts[$key])) {
                $sum += $parts[$key] * $share;
                $weight += $share;
            }
        }

        return $weight > 0 ? $sum / $weight : null;
    }

    /** A whole number, or null without any exam or quiz marks: attendance alone says nothing about learning. */
    public function student(array $parts): ?int
    {
        if (! isset($parts['exams']) && ! isset($parts['quizzes'])) {
            return null;
        }

        return $this->whole($this->weighted($parts, $this->settings['student_weights']));
    }

    /**
     * Without an appraisal there is no score for an employee, nor for a teacher who has no results either:
     * attendance alone says nothing about the work.
     */
    public function staff(string $kind, array $parts): ?int
    {
        if (! isset($parts['appraisal']) && ! isset($parts['results'])) {
            return null;
        }

        return $this->whole($this->weighted($parts, $this->settings["{$kind}_weights"]));
    }

    /** A teacher's results in one subject, from 0 to 100, measured against the class's other subjects. */
    public function results(float $average, ?float $others): float
    {
        ['level' => $level, 'per_point' => $perPoint] = $this->settings['teacher_results'];

        return $others === null ? $average : max(0, min(100, $level + ($average - $others) * $perPoint));
    }

    public function subject(?float $exams, ?float $quizzes): ?int
    {
        return $this->whole($this->weighted(['exams' => $exams, 'quizzes' => $quizzes], $this->settings['subject_weights']));
    }

    public function band(?int $score): ?string
    {
        if ($score === null) {
            return null;
        }
        foreach (['excellent', 'good', 'satisfactory'] as $band) {
            if ($score >= $this->settings['bands'][$band]) {
                return $band;
            }
        }

        return 'needs_support';
    }

    /**
     * @param ?float $change Points up or down since the exam before.
     * @return array{status: 'strong'|'needs_work'|'steady', reasons: list<'low'|'below_class'|'drop'>}
     */
    public function subjectStatus(int $score, ?float $classAverage, ?float $change): array
    {
        $limits = $this->settings['subjects'];
        if ($score >= $limits['strong']) {
            return ['status' => 'strong', 'reasons' => []];
        }
        $reasons = array_keys(array_filter([
            'low' => $score < $limits['weak'],
            'below_class' => $classAverage !== null && $classAverage - $score >= $limits['below_class'],
            'drop' => $change !== null && -$change >= $limits['drop'],
        ]));

        return ['status' => $reasons ? 'needs_work' : 'steady', 'reasons' => $reasons];
    }

    private function whole(?float $value): ?int
    {
        return $value === null ? null : (int) round($value);
    }
}
