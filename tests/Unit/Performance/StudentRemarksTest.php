<?php

namespace Tests\Unit\Performance;

use App\Services\Performance\StudentRemarks;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Every rule that writes a remark, one at a time. */
class StudentRemarksTest extends TestCase
{
    private static function subject(int $id, string $name, int $score, string $status = 'steady', array $more = []): array
    {
        return $more + ['id' => $id, 'name' => $name, 'score' => $score, 'status' => $status, 'reasons' => [], 'change' => null, 'class_average' => 65.0, 'marks' => []];
    }

    private static function mark(int $exam, ?float $percent): array
    {
        return ['exam_id' => $exam, 'percent' => $percent, 'absent' => $percent === null];
    }

    private static function exam(int $id, ?float $percent): array
    {
        return ['id' => $id, 'name' => "Term {$id}", 'percent' => $percent, 'absent' => $percent === null];
    }

    /** A student with nothing to remark on. */
    private static function person(array $change = []): array
    {
        return $change + [
            'score' => 65, 'band' => 'satisfactory', 'parts' => ['exams' => 65.0, 'quizzes' => 65.0, 'attendance' => 90.0, 'reviews' => 3.5],
            'subjects' => [], 'exams' => [], 'quizzes' => ['taken' => 4, 'missed' => 0],
            'attendance' => ['present' => 90, 'absent' => 5, 'leave' => 5, 'days' => 100, 'percent' => 90.0], 'reviews' => null,
        ];
    }

    private static function rated(array $points): array
    {
        return ['reviews' => ['points' => array_map(fn ($key, $average) => ['key' => $key, 'label' => ucfirst($key), 'average' => $average], array_keys($points), $points)]];
    }

    public static function rules(): array
    {
        $drop = ['change' => -18.0, 'reasons' => ['drop'], 'marks' => [self::mark(1, 72), self::mark(2, 54)]];

        return [
            'excellent overall' => [['score' => 91, 'band' => 'excellent'], 'strengths', 'Excellent overall result, with a score of 91.'],
            'strong subjects' => [['subjects' => [self::subject(1, 'Urdu', 76, 'strong'), self::subject(2, 'Mathematics', 88, 'strong')]], 'strengths', 'Strong in Mathematics (88%) and Urdu (76%).'],
            'harder work' => [['subjects' => [self::subject(2, 'Mathematics', 88, 'strong')]], 'suggestions', 'Ready for harder work in Mathematics: offer extra questions or a competition.'],
            'above the class' => [['subjects' => [self::subject(1, 'Urdu', 74, 'steady', ['class_average' => 55.0])]], 'strengths', 'Well above the class average in Urdu.'],
            'subject improved' => [['subjects' => [self::subject(1, 'Urdu', 60, 'steady', ['change' => 12.0, 'marks' => [self::mark(1, 50), self::mark(2, 62)]])]], 'strengths', 'Urdu improved from 50% to 62%.'],
            'exam result rose' => [['exams' => [self::exam(1, 60.0), self::exam(2, 71.4)]], 'strengths', 'The exam result rose from 60% to 71%.'],
            'regular attendance' => [['attendance' => ['absent' => 2, 'leave' => 1, 'percent' => 97.0]], 'strengths', 'Attends very regularly (97%).'],
            'high ratings' => [self::rated(['behaviour' => 5.0, 'effort' => 4.6, 'homework' => 4.0]), 'strengths', 'Teachers rate behaviour and effort highly.'],

            'low overall' => [['score' => 41, 'band' => 'needs_support'], 'concerns', 'The overall score of 41 is low, and support is needed.'],
            'weak subject' => [['subjects' => [self::subject(1, 'Urdu', 38, 'needs_work', ['reasons' => ['low', 'below_class']])]], 'concerns', 'Weak in Urdu (38%).'],
            'weak subject, what to do' => [['subjects' => [self::subject(1, 'Urdu', 38, 'needs_work', ['reasons' => ['low']])]], 'suggestions', 'Arrange extra lessons in Urdu, starting with the basics.'],
            'below the class' => [['subjects' => [self::subject(1, 'Urdu', 55, 'needs_work', ['reasons' => ['below_class'], 'class_average' => 75.4])]], 'concerns', 'Urdu is 20 points below the class average.'],
            'subject fell' => [['subjects' => [self::subject(1, 'Mathematics', 60, 'needs_work', $drop)]], 'concerns', 'Mathematics fell from 72% to 54%.'],
            'subject fell, what to do' => [['subjects' => [self::subject(1, 'Mathematics', 60, 'needs_work', $drop)]], 'suggestions', 'Arrange extra practice in Mathematics and check again at the next quiz.'],
            'exam result fell' => [['exams' => [self::exam(1, 70.0), self::exam(2, 58.0)]], 'concerns', 'The exam result fell from 70% to 58%.'],
            'missed a whole exam' => [['exams' => [self::exam(1, 70.0), self::exam(2, null)]], 'concerns', 'Missed the whole of Term 2.'],
            'missed one paper' => [['exams' => [self::exam(1, 60.0)], 'subjects' => [self::subject(1, 'Urdu', 0, 'absent', ['score' => null, 'marks' => [self::mark(1, null)]])]], 'concerns', 'Did not sit Urdu in Term 1.'],
            'low attendance' => [['attendance' => ['absent' => 25, 'leave' => 4, 'percent' => 71.0]], 'concerns', 'Attendance is only 71%, with 25 days absent without leave.'],
            'one day absent' => [['attendance' => ['absent' => 1, 'leave' => 1, 'percent' => 60.0]], 'concerns', 'Attendance is only 60%, with 1 day absent without leave.'],
            'low attendance through leave' => [['attendance' => ['absent' => 2, 'leave' => 30, 'percent' => 68.0]], 'concerns', 'Attendance is only 68%, mostly because of leave.'],
            'missed quizzes' => [['quizzes' => ['taken' => 4, 'missed' => 2]], 'concerns', 'Missed 2 of 6 quizzes.'],
            'low ratings' => [self::rated(['homework' => 2.0, 'effort' => 3.0]), 'concerns', 'Teachers rate homework low.'],
            'low ratings, what to do' => [self::rated(['homework' => 2.0]), 'suggestions', 'Ask the parents to check the homework diary every day.'],
            'better in quizzes' => [['parts' => ['exams' => 55.0, 'quizzes' => 80.0]], 'suggestions', 'Quizzes (80%) go better than exams (55%). Practise whole papers against the clock.'],
            'better in exams' => [['parts' => ['exams' => 80.0, 'quizzes' => 55.0]], 'suggestions', 'Exams (80%) go better than quizzes (55%). Encourage steady revision between exams.'],
            'nothing special' => [[], 'suggestions', 'Keep up the steady work and aim for the next band.'],
        ];
    }

    #[DataProvider('rules')]
    public function test_each_rule(array $change, string $list, string $text): void
    {
        $remarks = (new StudentRemarks(config('performance')))->for(self::person($change));
        $this->assertContains($text, array_column($remarks[$list], 'text'));
    }

    public function test_an_ordinary_student_gets_no_concerns_and_a_student_without_marks_no_empty_praise(): void
    {
        $rules = new StudentRemarks(config('performance'));
        $this->assertSame([], $rules->for(self::person())['concerns']);
        $none = $rules->for(self::person(['score' => null, 'band' => null, 'attendance' => null, 'parts' => ['exams' => null, 'quizzes' => null]]));
        $this->assertSame(['strengths' => [], 'concerns' => [], 'suggestions' => []], $none);
    }

    public function test_only_the_most_important_are_kept_and_the_worst_comes_first(): void
    {
        $remarks = (new StudentRemarks(config('performance')))->for(self::person([
            'score' => 30, 'band' => 'needs_support', 'exams' => [self::exam(1, 60.0), self::exam(2, 30.0)],
            'attendance' => ['absent' => 40, 'leave' => 0, 'percent' => 60.0], 'quizzes' => ['taken' => 1, 'missed' => 5],
            'subjects' => [self::subject(1, 'Urdu', 20, 'needs_work', ['reasons' => ['low']]), self::subject(2, 'English', 45, 'needs_work', ['reasons' => ['below_class']])],
        ] + self::rated(['homework' => 1.0, 'effort' => 2.0])));
        $this->assertSame(['overall', 'subject_low', 'exams_down', 'attendance', 'reviews'], array_column($remarks['concerns'], 'key'));
        $this->assertCount(StudentRemarks::MOST['suggestions'], $remarks['suggestions']);
        $this->assertSame('overall', $remarks['suggestions'][0]['key']);
    }
}
