<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\Concerns\MatchesTextSnapshots;
use Tests\TenantTestCase;

/**
 * Printable exam reports opened from the new UI, with marks entered through the new API.
 * They must read exactly like the classic reports (same snapshots as Characterization\ExamResultsTest).
 */
class ExamPrintTest extends TenantTestCase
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

    private function enterMarks(string $subject, array $marksByStudent): void
    {
        $subjectId = DB::table('subjects')->where(['class_id' => $this->classId, 'name' => $subject])->value('id');
        $students = [];
        foreach ($marksByStudent as $index => [$written, $oral, $present]) {
            $students[] = ['id' => $this->students[$index], 'marks' => [
                ['marks' => $present ? $written : null, 'present' => $present],
                ['marks' => $present ? $oral : null, 'present' => $present],
            ]];
        }

        $this->putJson($this->tenantUrl("spa-api/v1/exams/{$this->examId}/marks/{$subjectId}"), [
            'parts' => [['name' => 'Written', 'marks' => 80], ['name' => 'Oral', 'marks' => 20]],
            'students' => $students,
        ])->assertOk();
    }

    private function enterAllMarks(): void
    {
        $this->enterMarks('English', [[72, 18, true], [55.5, 12, true]]);
        $this->enterMarks('Mathematics', [[78, 19, true], [40, 10, true]]);
        $this->enterMarks('Urdu', [[60, 15, true], [0, 0, false]]);
    }

    public function test_reports_read_like_the_classic_ones(): void
    {
        $this->enterAllMarks();
        $english = DB::table('subjects')->where(['class_id' => $this->classId, 'name' => 'English'])->value('id');

        $this->assertMatchesRenderedSnapshot('exam-tabulation-sheet',
            $this->get($this->tenantUrl("print/exams/tabulation-sheet?exam={$this->examId}&class={$this->classId}"))->assertOk()->getContent());
        $this->assertMatchesRenderedSnapshot('exam-average-result',
            $this->get($this->tenantUrl("print/exams/average-result?exams[]={$this->examId}&class={$this->classId}"))->assertOk()->getContent());
        $this->assertMatchesRenderedSnapshot('exam-student-transcript',
            $this->get($this->tenantUrl("print/exams/transcript?exams[]={$this->examId}&student_id={$this->students[0]}"))->assertOk()->getContent());
        $this->assertMatchesRenderedSnapshot('exam-award-list',
            $this->get($this->tenantUrl("print/exams/award-list?exam={$this->examId}&class={$this->classId}&subject={$english}"))->assertOk()->getContent());
        $this->get($this->tenantUrl("print/exams/class-transcripts?exams[]={$this->examId}&class={$this->classId}"))->assertOk()->assertSee('Ali Tariq');
    }

    public function test_nothing_to_print_and_permissions(): void
    {
        $this->get($this->tenantUrl("print/exams/tabulation-sheet?exam={$this->examId}&class={$this->classId}"))
            ->assertStatus(422)->assertSee('No marks are entered for this class in this exam yet.');
        $this->get($this->tenantUrl('print/exams/tabulation-sheet'))->assertStatus(422)->assertSee('Something is missing');

        $this->actingAs($this->userWithPermissions(['exam-reports.index']))
            ->get($this->tenantUrl("print/exams/tabulation-sheet?exam={$this->examId}&class={$this->classId}"))->assertForbidden();
    }

    public function test_report_lookups(): void
    {
        $user = $this->userWithPermissions([]);
        $this->actingAs($user)->getJson($this->tenantUrl('spa-api/v1/lookups/exams'))->assertOk()->assertJsonPath('data.0.name', 'First Term Exam');
        $this->actingAs($user)->getJson($this->tenantUrl("spa-api/v1/lookups/subjects?class_id={$this->classId}"))->assertOk()->assertJsonCount(3, 'data');
    }
}
