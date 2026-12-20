<?php

namespace Tests\Feature\Characterization;

use App\Model\StudentResult;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MatchesTextSnapshots;
use Tests\TenantTestCase;

/**
 * Characterization tests for marks entry and the printed result sheets
 * (tabulation sheet, average result, transcripts). Grades and percentages are
 * worked out inside the printable views, so their visible text is snapshotted.
 */
class ExamResultsTest extends TenantTestCase
{
    use MatchesTextSnapshots;

    private int $examId;
    private int $classId;
    private array $students;

    protected function setUp(): void
    {
        parent::setUp();
        $this->examId = (int) DB::table('exams')->value('id');
        $this->classId = (int) DB::table('classes')->where('name', 'Class 1')->value('id');
        $this->students = DB::table('students')->where('class_id', $this->classId)->orderBy('id')->pluck('id')->all();
        $this->actingAs($this->developer());
    }

    /** Enter Written (80) + Oral (20) marks for one subject. */
    private function enterMarks(string $subject, array $marksByStudent): void
    {
        $subjectId = DB::table('subjects')->where(['class_id' => $this->classId, 'name' => $subject])->value('id');
        $students = [];
        foreach ($marksByStudent as $index => [$written, $oral, $present]) {
            $students[$this->students[$index]] = ['obtain_marks' => [
                ['name' => 'Written', 'marks' => $written, 'attendance' => $present ? 'true' : 'false'],
                ['name' => 'Oral', 'marks' => $oral, 'attendance' => $present ? 'true' : 'false'],
            ]];
        }

        $this->post($this->tenantUrl('manage-result/make'), [
            'exam' => $this->examId,
            'class' => $this->classId,
            'subject' => $subjectId,
            'total_marks' => 100,
            'attributes' => [['name' => 'Written', 'marks' => 80], ['name' => 'Oral', 'marks' => 20]],
            'students' => $students,
        ])->assertRedirect($this->tenantUrl('manage-result'));
    }

    private function enterAllMarks(): void
    {
        // [written, oral, present] for Ali (index 0) and Hamza (index 1)
        $this->enterMarks('English', [[72, 18, true], [55.5, 12, true]]);
        $this->enterMarks('Mathematics', [[78, 19, true], [40, 10, true]]);
        $this->enterMarks('Urdu', [[60, 15, true], [0, 0, false]]);
    }

    public function test_marks_entry_saves_totals_per_subject(): void
    {
        $this->enterAllMarks();

        $totals = StudentResult::where('exam_id', $this->examId)->orderBy('student_id')->orderBy('subject_id')
            ->get()->map(fn ($r) => [$r->student_id, $r->subject_id, (float) $r->total_obtain_marks]);

        $this->assertCount(6, $totals);
        $this->assertSame([90.0, 97.0, 75.0], $totals->where(0, $this->students[0])->pluck(2)->values()->all());
        $this->assertSame([67.5, 50.0, 0.0], $totals->where(0, $this->students[1])->pluck(2)->values()->all());

        $absent = StudentResult::where(['exam_id' => $this->examId, 'student_id' => $this->students[1]])
            ->orderByDesc('subject_id')->first();
        $this->assertFalse($absent->obtain_marks[0]->attendance);
        $this->assertSame(2, DB::table('exam_remarks')->where('exam_id', $this->examId)->count());
    }

    public function test_entering_marks_again_updates_instead_of_duplicating(): void
    {
        $this->enterMarks('English', [[72, 18, true], [55.5, 12, true]]);
        $this->enterMarks('English', [[70, 20, true], [50, 10, true]]);

        $this->assertSame(2, StudentResult::where('exam_id', $this->examId)->count());
        $this->assertSame(90.0, (float) StudentResult::where('student_id', $this->students[0])->value('total_obtain_marks'));
    }

    public function test_tabulation_sheet_text_is_unchanged(): void
    {
        $this->enterAllMarks();

        $html = $this->post($this->tenantUrl('exam-reports/tabulation-sheet'), [
            'exam' => $this->examId, 'class' => $this->classId,
        ])->assertOk()->getContent();

        $this->assertMatchesRenderedSnapshot('exam-tabulation-sheet', $html);
    }

    public function test_average_result_text_is_unchanged(): void
    {
        $this->enterAllMarks();

        $html = $this->post($this->tenantUrl('exam-reports/average-result'), [
            'exams' => [$this->examId], 'class' => $this->classId,
        ])->assertOk()->getContent();

        $this->assertMatchesRenderedSnapshot('exam-average-result', $html);
    }

    public function test_student_transcript_text_is_unchanged(): void
    {
        $this->enterAllMarks();

        $html = $this->post($this->tenantUrl('exam-reports/result-transcript'), [
            'exams' => [$this->examId], 'student_id' => $this->students[0],
        ])->assertOk()->getContent();

        $this->assertMatchesRenderedSnapshot('exam-student-transcript', $html);
    }

    public function test_award_list_text_is_unchanged(): void
    {
        $this->enterAllMarks();
        $subjectId = DB::table('subjects')->where(['class_id' => $this->classId, 'name' => 'English'])->value('id');

        $response = $this->post($this->tenantUrl('exam-reports/award-list'), [
            'exam' => $this->examId, 'class' => $this->classId, 'subject' => $subjectId,
        ]);

        $response->assertOk();
        $this->assertMatchesRenderedSnapshot('exam-award-list', $response->getContent());
    }
}
