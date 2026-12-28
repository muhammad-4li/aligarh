<?php

namespace Tests\Unit\Performance;

use App\Services\Performance\StaffRemarks;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Every rule of the staff remarks, one at a time. */
class StaffRemarksTest extends TestCase
{
    private static function person(array $change = []): array
    {
        return $change + [
            'score' => 78, 'band' => 'good', 'attendance' => ['absent' => 5, 'leave' => 2, 'percent' => 90.0],
            'appraisal' => self::appraisal(['teaching' => 4.0]), 'teaching' => ['subjects' => [self::subject()]],
            'records' => ['percent' => 90.0, 'marks' => ['done' => 1, 'expected' => 1, 'missing' => []], 'quizzes' => null, 'reviews' => null],
        ];
    }

    private static function appraisal(array $points, array $history = [4.0]): array
    {
        return [
            'average' => end($history), 'points' => array_map(fn ($key, $average) => ['key' => $key, 'label' => ucfirst(str_replace('_', ' ', $key)), 'average' => $average], array_keys($points), $points),
            'history' => array_map(fn ($average) => ['average' => $average], $history),
        ];
    }

    private static function subject(array $change = []): array
    {
        return $change + ['name' => 'Urdu', 'class' => 'Class 1', 'average' => 70.0, 'others' => 70.0, 'before' => 70.0, 'now' => 70.0];
    }

    private static function records(array $change): array
    {
        return ['records' => $change + ['percent' => 50.0, 'marks' => null, 'quizzes' => null, 'reviews' => null]];
    }

    public static function rules(): array
    {
        $subject = fn (array $change) => ['teaching' => ['subjects' => [self::subject($change)]]];
        $paper = fn (string $name) => ['subject' => $name, 'class' => 'Class 1', 'exam' => 'Mid Term'];

        return [
            'excellent' => [['score' => 91, 'band' => 'excellent'], 'strengths', 'Excellent overall, with a score of 91.'],
            'needs support' => [['score' => 41, 'band' => 'needs_support'], 'suggestions', 'Agree two or three clear goals and meet again in a month.'],
            'no appraisal' => [['appraisal' => null], 'suggestions', 'Add an appraisal, so the report has a full picture.'],
            'rated high' => [['appraisal' => self::appraisal(['teaching' => 4.8, 'teamwork' => 4.5])], 'strengths', 'Rated highly for teaching and teamwork.'],
            'rated low' => [['appraisal' => self::appraisal(['class_control' => 2.0])], 'concerns', 'Rated low for class control.'],
            'rated low, what to do' => [['appraisal' => self::appraisal(['class_control' => 2.0])], 'suggestions', 'Agree classroom rules and give support in the hardest classes.'],
            'appraisal fell' => [['appraisal' => self::appraisal(['teaching' => 4.0], [4.4, 3.6])], 'concerns', 'The appraisal fell from 4.4 to 3.6 out of 5.'],
            'appraisal fell, what to do' => [['appraisal' => self::appraisal(['teaching' => 4.0], [4.4, 3.6])], 'suggestions', 'Ask what has changed since the last appraisal, and what would help.'],
            'regular' => [['attendance' => ['absent' => 1, 'leave' => 0, 'percent' => 98.0]], 'strengths', 'Attends very regularly (98%).'],
            'absent' => [['attendance' => ['absent' => 30, 'leave' => 1, 'percent' => 70.0]], 'concerns', 'Attendance is only 70%, with 30 days absent without leave.'],
            'on leave' => [['attendance' => ['absent' => 1, 'leave' => 30, 'percent' => 70.0]], 'concerns', 'Attendance is only 70%, mostly because of leave.'],
            'above the class' => [$subject(['average' => 80.0]), 'strengths', 'Urdu (Class 1): well above the same class in other subjects.'],
            'below the class' => [$subject(['average' => 60.0]), 'concerns', 'Urdu (Class 1): well below the same class in other subjects.'],
            'results fell' => [$subject(['now' => 55.0]), 'concerns', 'Urdu (Class 1) fell from 70% to 55%.'],
            'results rose' => [$subject(['now' => 85.0]), 'strengths', 'Urdu (Class 1) improved from 70% to 85%.'],
            'records complete' => [self::records(['percent' => 100.0, 'marks' => ['done' => 2, 'expected' => 2, 'missing' => []]]), 'strengths', 'Keeps the records complete: marks, quizzes and monthly ratings.'],
            'marks missing' => [self::records(['marks' => ['done' => 0, 'expected' => 1, 'missing' => [$paper('Urdu')]]]), 'concerns', 'Marks are not entered for Urdu (Class 1) in Mid Term.'],
            'many marks missing' => [self::records(['marks' => ['done' => 0, 'expected' => 5, 'missing' => array_map($paper, ['A', 'B', 'C', 'D', 'E'])]]), 'concerns', 'Marks are not entered for A (Class 1) in Mid Term, B (Class 1) in Mid Term, C (Class 1) in Mid Term and 2 more.'],
            'ratings missing' => [self::records(['reviews' => ['done' => 10, 'expected' => 40]]), 'concerns', 'Monthly ratings are filled in for 10 of 40.'],
            'no quizzes' => [self::records(['quizzes' => ['held' => 0, 'done' => 0, 'expected' => 1, 'missing' => ['Urdu (Class 1)']]]), 'concerns', 'No quiz yet in Urdu (Class 1).'],
            'nothing special' => [[], 'suggestions', 'Keep up the steady work, and say thank you for it.'],
        ];
    }

    #[DataProvider('rules')]
    public function test_each_rule(array $change, string $list, string $text): void
    {
        $this->assertContains($text, array_column((new StaffRemarks(config('performance')))->for(self::person($change))[$list], 'text'));
    }

    public function test_an_ordinary_person_gets_no_concerns_and_an_employee_has_no_teaching(): void
    {
        $rules = new StaffRemarks(config('performance'));
        $this->assertSame([], $rules->for(self::person())['concerns']);
        $this->assertSame([], $rules->for(self::person(['teaching' => null, 'records' => null]))['concerns']);
    }
}
