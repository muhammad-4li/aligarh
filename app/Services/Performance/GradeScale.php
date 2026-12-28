<?php

namespace App\Services\Performance;

use Illuminate\Support\Facades\DB;

/** The school's exam grades, matched as on the result card (exam-transcript-calc.js): the last row that fits. */
final class GradeScale
{
    /** @param list<array{from: float, to: float, grade: string}> $rows In the order of the grades table. */
    public function __construct(private array $rows, private float $passMark = 40) {}

    public static function load(float $passMark): self
    {
        return new self(DB::table('grades')->orderBy('id')->get()->map(fn ($row) => [
            'from' => (float) $row->from_percent, 'to' => (float) $row->to_percent, 'grade' => $row->prifix,
        ])->all(), $passMark);
    }

    public function for(?float $percent): ?string
    {
        $grade = null;
        foreach ($percent === null ? [] : $this->rows as $row) {
            if ($row['from'] <= $percent && $percent <= $row['to']) {
                $grade = $row['grade'];
            }
        }

        return $grade;
    }

    /**
     * The grade of a whole exam. One failed subject fails the exam, as on the result card, and a paper not
     * sat counts as 0 there.
     *
     * @param iterable<float> $papers Percentage of each subject.
     */
    public function forExam(float $percent, iterable $papers): ?string
    {
        foreach ($papers as $paper) {
            if (strtolower($this->for($paper) ?? '') === 'f') {
                return $this->for($paper);
            }
        }

        return $this->for($percent);
    }

    /** F is a fail, as on the result card. A percentage without a grade is judged by the pass mark. */
    public function passes(float $percent): bool
    {
        $grade = $this->for($percent);

        return $grade === null ? $percent >= $this->passMark : strtolower($grade) !== 'f';
    }

    /** @return list<string> Best grade first. */
    public function names(): array
    {
        return collect($this->rows)->sortByDesc('from')->pluck('grade')->unique()->values()->all();
    }
}
