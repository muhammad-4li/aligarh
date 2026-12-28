<?php

namespace Tests\Unit\Performance;

use App\Services\Performance\GradeScale;
use App\Services\Performance\Scores;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ScoresTest extends TestCase
{
    private function scores(): Scores
    {
        return new Scores(require __DIR__ . '/../../../config/performance.php');
    }

    public function test_a_missing_part_is_left_out_and_the_others_count_for_more(): void
    {
        $scores = $this->scores();
        // 50/20/15/15: (80*50 + 60*20 + 90*15 + 100*15) / 100
        $this->assertSame(81, $scores->student(['exams' => 80, 'quizzes' => 60, 'attendance' => 90, 'reviews' => 100]));
        // Without ratings: (80*50 + 60*20 + 90*15) / 85
        $this->assertSame(77, $scores->student(['exams' => 80, 'quizzes' => 60, 'attendance' => 90, 'reviews' => null]));
        $this->assertSame(74, $scores->subject(80, 60));
        $this->assertSame(60, $scores->subject(null, 60));
        $this->assertNull($scores->subject(null, null));
    }

    public function test_zero_marks_count_but_no_marks_give_no_score(): void
    {
        $scores = $this->scores();
        $this->assertSame(0, $scores->student(['exams' => 0.0, 'quizzes' => null, 'attendance' => null, 'reviews' => null]));
        $this->assertNull($scores->student(['exams' => null, 'quizzes' => null, 'attendance' => 100, 'reviews' => 100]));
        $this->assertNull($scores->band(null));
    }

    public static function bands(): array
    {
        return [[100, 'excellent'], [85, 'excellent'], [84, 'good'], [70, 'good'], [69, 'satisfactory'], [55, 'satisfactory'], [54, 'needs_support'], [0, 'needs_support']];
    }

    #[DataProvider('bands')]
    public function test_bands(int $score, string $band): void
    {
        $this->assertSame($band, $this->scores()->band($score));
    }

    public static function subjects(): array
    {
        return [
            'strong' => [75, 70.0, null, 'strong', []],
            'strong even after a fall' => [80, 82.0, -18.0, 'strong', []],
            'steady' => [60, 70.0, -5.0, 'steady', []],
            'low' => [49, 50.0, null, 'needs_work', ['low']],
            'exactly at the limit is not low' => [50, 60.0, null, 'steady', []],
            'far below the class' => [60, 75.0, null, 'needs_work', ['below_class']],
            'fell' => [60, 60.0, -15.0, 'needs_work', ['drop']],
            'all three' => [30, 60.0, -20.0, 'needs_work', ['low', 'below_class', 'drop']],
            'nothing to compare with' => [60, null, null, 'steady', []],
        ];
    }

    #[DataProvider('subjects')]
    public function test_strong_and_weak_subjects(int $score, ?float $class, ?float $change, string $status, array $reasons): void
    {
        $this->assertSame(['status' => $status, 'reasons' => $reasons], $this->scores()->subjectStatus($score, $class, $change));
    }

    public function test_staff_need_an_appraisal_or_results_for_a_score(): void
    {
        $scores = new Scores(require __DIR__ . '/../../../config/performance.php');
        $this->assertNull($scores->staff('employee', ['attendance' => 100.0]), 'Attendance alone is no score');
        $this->assertNull($scores->staff('teacher', ['attendance' => 100.0, 'records' => 100.0]));
        $this->assertSame(85, $scores->staff('employee', ['appraisal' => 80.0, 'attendance' => 90.0]));
        $this->assertSame(83, $scores->staff('teacher', ['appraisal' => 80.0, 'attendance' => 90.0, 'results' => 75.0, 'records' => 100.0]));
        $this->assertSame(83, $scores->staff('teacher', ['attendance' => 90.0, 'results' => 75.0]), 'Without the rest, 25 and 25');
    }

    public function test_a_teachers_results_are_measured_against_the_same_class(): void
    {
        $scores = new Scores(require __DIR__ . '/../../../config/performance.php');
        $this->assertSame(75.0, $scores->results(48, 48), 'Level with the class, however weak it is');
        $this->assertSame(95.0, $scores->results(58, 48));
        $this->assertSame(55.0, $scores->results(80, 90));
        $this->assertEquals(100, $scores->results(90, 50));
        $this->assertEquals(0, $scores->results(20, 90));
        $this->assertSame(64.0, $scores->results(64, null), 'Nothing to compare with');
    }

    public function test_grades_match_the_result_card(): void
    {
        $scale = new GradeScale([
            ['from' => 79.9, 'to' => 100.0, 'grade' => 'A+'], ['from' => 69.9, 'to' => 79.9, 'grade' => 'A'], ['from' => 2.0, 'to' => 39.9, 'grade' => 'F'],
        ], 40);
        $this->assertSame('A+', $scale->for(100));
        $this->assertSame('A', $scale->for(79.9), 'On a shared edge the last row wins');
        $this->assertSame('A', $scale->forExam(75, [90, 70]));
        $this->assertSame('F', $scale->forExam(75, [90, 30]), 'One failed subject fails the exam');
        $this->assertNull($scale->for(1.5), 'Below the lowest grade');
        $this->assertNull($scale->for(null));
        $this->assertTrue($scale->passes(75));
        $this->assertFalse($scale->passes(20));
        $this->assertFalse($scale->passes(1.5), 'No grade: judged by the pass mark');
        $this->assertTrue($scale->passes(50));
        $this->assertSame(['A+', 'A', 'F'], $scale->names());
    }
}
