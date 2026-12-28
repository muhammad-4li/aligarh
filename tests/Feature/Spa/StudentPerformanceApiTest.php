<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TenantTestCase;

/** The student performance reports. Class 1 has Ali (1) and Hamza (3); subjects 1 English, 2 Mathematics, 3 Urdu. */
class StudentPerformanceApiTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->userWithPermissions(['student-performance.index']));
    }

    private function url(string $path): string
    {
        return $this->tenantUrl("spa-api/v1/performance/{$path}");
    }

    private function exam(string $name, string $date, array $more = []): int
    {
        return DB::table('exams')->insertGetId($more + ['category_id' => 1, 'academic_session_id' => 1, 'name' => $name, 'start_date' => $date, 'end_date' => $date, 'active' => 1, 'created_by' => 1]);
    }

    /** @param array<int, ?float> $marks By student; null is absent. Out of 50. */
    private function marks(int $exam, int $subject, array $marks, int $class = 1): void
    {
        $sheet = DB::table('subject_result_attributes')->insertGetId(['subject_id' => $subject, 'exam_id' => $exam, 'class_id' => $class, 'total_marks' => 50, 'attributes' => '[{"name":"Theory","marks":50}]', 'created_at' => now(), 'updated_at' => now()]);
        foreach ($marks as $student => $mark) {
            DB::table('student_results')->insert([
                'exam_id' => $exam, 'subject_id' => $subject, 'subject_result_attribute_id' => $sheet, 'exam_remark_id' => 0, 'student_id' => $student, 'created_by' => 1,
                'obtain_marks' => json_encode([['name' => 'Theory', 'marks' => $mark ?? 0, 'attendance' => $mark !== null]]), 'total_obtain_marks' => $mark ?? 0,
            ]);
        }
    }

    /** @param array<int, ?float> $marks By student; null is absent. Out of 10. */
    private function quiz(?int $subject, string $date, array $marks, array $more = []): void
    {
        DB::table('quizzes')->insert($more + ['id' => $id = (string) Str::uuid(), 'title' => 'Quiz', 'class_id' => 1, 'subject_id' => $subject, 'academic_session_id' => 1, 'date' => $date, 'total_marks' => '10']);
        foreach ($marks as $student => $mark) {
            DB::table('quiz_result')->insert(['id' => (string) Str::uuid(), 'quiz_id' => $id, 'student_id' => $student, 'obtain_marks' => (string) ($mark ?? 0), 'present' => $mark !== null]);
        }
    }

    private function attend(int $student, string $date, bool $present, ?int $leave = null): void
    {
        DB::table('student_attendances')->insert(['student_id' => $student, 'date' => $date, 'status' => $present, 'leave_id' => $leave, 'user_id' => 1, 'created_by' => 1]);
    }

    private function review(int $student, string $month, int $rating, ?string $comment = null): void
    {
        DB::table('student_reviews')->insert(['student_id' => $student, 'academic_session_id' => 1, 'class_id' => 1, 'month' => $month, 'participation' => $rating, 'homework' => $rating, 'behaviour' => $rating, 'effort' => $rating, 'punctuality' => $rating, 'comment' => $comment, 'created_by' => 1]);
    }

    /** Two exams, quizzes, attendance and reviews for the class. */
    private function fill(): array
    {
        DB::table('student_attendances')->delete();
        $first = $this->exam('Assessment', '2025-06-02');
        $second = $this->exam('Half yearly', '2025-10-06');
        $this->marks($first, 1, [1 => 40, 3 => 20]);
        $this->marks($first, 2, [1 => 45, 3 => 35]);
        $this->marks($second, 1, [1 => 42, 3 => 15]);
        $this->marks($second, 2, [1 => 45, 3 => 20]);
        $this->marks($second, 3, [1 => 30, 3 => null]);
        $this->quiz(1, '2025-09-01', [1 => 9, 3 => null]);
        $this->quiz(null, '2025-09-08', [1 => 7, 3 => 5]);
        foreach (['2025-10-01', '2025-10-02', '2025-10-03', '2025-10-06'] as $i => $day) {
            $this->attend(1, $day, true);
            $this->attend(3, $day, $i === 0, $i === 1 ? 5 : null);
        }
        $this->review(1, '2025-09-01', 4);
        $this->review(1, '2025-10-01', 5, 'A helpful student.');

        return [$first, $second];
    }

    public function test_one_students_report(): void
    {
        [$first, $second] = $this->fill();
        $data = $this->getJson($this->url('students/1'))->assertOk()
            ->assertJsonPath('data.period', ['session' => '2025-2026', 'from' => '2025-04-01', 'to' => '2025-10-20'])
            ->json('data.student');

        $this->assertSame('Class 1', $data['student']['class']['name']);
        // 85 of 100, then 117 of 150: as the result card adds them up.
        $this->assertEquals([85, 78], array_column($data['exams'], 'percent'));
        $this->assertSame(['A+', 'A'], array_column($data['exams'], 'grade'));
        $this->assertEquals(['exams' => 80.8, 'quizzes' => 80, 'attendance' => 100, 'reviews' => 4.5], $data['parts']);
        // (80.8*50 + 80*20 + 100*15 + 90*15) / 100
        $this->assertSame(85, $data['score']);
        $this->assertSame('excellent', $data['band']);
        $this->assertSame(['month' => '2025-10', 'text' => 'A helpful student.'], $data['reviews']['comment']);

        $english = collect($data['subjects'])->firstWhere('name', 'English');
        // Exams 82 of 100, quiz 90; class: Ali 84, Hamza 35.
        $this->assertEquals([82, 90, 84, 4, 59.5, 'strong'], [$english['exams'], $english['quizzes'], $english['score'], $english['change'], $english['class_average'], $english['status']]);
        $this->assertSame([$first, $second], array_column($english['marks'], 'exam_id'));
        $this->assertStringStartsWith('Excellent overall result', $data['remarks']['strengths'][0]['text']);
    }

    public function test_a_missed_paper_is_absent_and_not_weak(): void
    {
        $this->fill();
        $data = $this->getJson($this->url('students/3'))->assertOk()->json('data.student');

        $urdu = collect($data['subjects'])->firstWhere('name', 'Urdu');
        $this->assertSame([null, 'absent', []], [$urdu['score'], $urdu['status'], $urdu['reasons']]);
        // 35 of 150 on the result card, with the missed paper as 0.
        $this->assertEquals(23.33, $data['exams'][1]['percent']);
        $this->assertSame(['taken' => 1, 'missed' => 1], $data['quizzes']);
        $this->assertSame(['present' => 1, 'absent' => 2, 'leave' => 1, 'days' => 4], array_slice($data['attendance'], 0, 4));
        $this->assertSame('needs_support', $data['band']);
        $this->assertContains('Did not sit Urdu in Half yearly.', array_column($data['remarks']['concerns'], 'text'));

        $maths = collect($data['subjects'])->firstWhere('name', 'Mathematics');
        $this->assertSame(['below_class', 'drop'], $maths['reasons']);
    }

    public function test_no_marks_means_not_enough_data(): void
    {
        $this->getJson($this->url('students/1'))->assertOk()
            ->assertJsonPath('data.student.score', null)->assertJsonPath('data.student.band', null)
            ->assertJsonPath('data.student.subjects', [])->assertJsonPath('data.student.remarks.concerns', []);
    }

    public function test_only_this_sessions_active_exams_and_the_period_count(): void
    {
        [$first, $second] = $this->fill();
        $this->marks($this->exam('Hidden', '2025-07-01', ['active' => 0]), 1, [1 => 0]);
        $this->marks($this->exam('Other session', '2025-08-01', ['academic_session_id' => 99]), 1, [1 => 0]);
        $this->quiz(1, '2025-09-02', [1 => 0], ['academic_session_id' => 99]);

        $this->assertSame([$first, $second], $this->getJson($this->url('students/1'))->collect('data.student.exams')->pluck('id')->all());
        $late = $this->getJson($this->url('students/1?from=2025-10-01&to=2025-10-31'))->assertOk()->json('data.student');
        $this->assertSame([$second], array_column($late['exams'], 'id'));
        $this->assertNull($late['parts']['quizzes']);
        $this->assertSame(1, $late['reviews']['months']);
    }

    public function test_the_last_mark_of_a_day_counts(): void
    {
        DB::table('student_attendances')->delete();
        $this->attend(1, '2025-10-01', false);
        $this->attend(1, '2025-10-01', true);
        $this->assertSame(['present' => 1, 'absent' => 0, 'leave' => 0, 'days' => 1], array_slice($this->getJson($this->url('students/1'))->json('data.student.attendance'), 0, 4));
        $this->assertSame(1, $this->getJson($this->url('attendance'))->json('data.total.days'));
    }

    public function test_class_and_class_print(): void
    {
        $this->fill();
        $data = $this->getJson($this->url('classes/1'))->assertOk()->json('data');
        $this->assertSame(['Ali Tariq', 'Hamza Hussain'], array_column($data['students'], 'name'));
        $this->assertSame(['English', 'Mathematics', 'Urdu'], array_column($data['subjects'], 'name'));
        $this->assertSame([1, 0, 0, 1], array_column($data['bands'], 'count'));
        $this->assertEquals([59.5, 1, 1], [$data['subjects'][0]['average'], $data['subjects'][0]['strong'], $data['subjects'][0]['needs_work']]);
        $this->assertEquals(62.5, $data['attendance']);

        $all = $this->getJson($this->url('classes/1/students?section_id=1'))->assertOk()->json('data.students');
        $this->assertCount(2, $all);
        $this->assertSame($this->getJson($this->url('students/3'))->json('data.student'), $all[1]);
        $this->getJson($this->url('classes/1?section_id=2'))->assertUnprocessable()->assertJsonValidationErrors('section_id');
        $this->getJson($this->url('classes/999'))->assertNotFound();
    }

    public function test_subject_analysis(): void
    {
        $this->fill();
        $data = $this->getJson($this->url('classes/1/subjects/2'))->assertOk()->json('data');
        $this->assertSame('Mathematics', $data['subject']['name']);
        $this->assertEquals([65, 90, 40, 2, 100], [$data['exams'][1]['average'], $data['exams'][1]['highest'], $data['exams'][1]['lowest'], $data['exams'][1]['sat'], $data['exams'][1]['pass_rate']]);
        $this->assertSame(1, collect($data['exams'][1]['grades'])->firstWhere('grade', 'A+')['count']);
        $this->assertSame(['Ali Tariq', 'Hamza Hussain'], array_column($data['students'], 'name'));

        $urdu = $this->getJson($this->url('classes/1/subjects/3'))->json('data.exams.0');
        $this->assertSame([1, 1], [$urdu['sat'], $urdu['absent']]);
        $this->getJson($this->url('classes/1/subjects/4'))->assertNotFound();
    }

    public function test_attention_lists_who_needs_help_and_why(): void
    {
        $this->fill();
        $data = $this->getJson($this->url('attention'))->assertOk()->json('data');
        $this->assertSame(4, $data['looked_at']);
        $this->assertSame([['Hamza Hussain', 'urgent']], array_map(fn ($row) => [$row['name'], $row['level']], $data['students']));
        $this->assertStringContainsString('low, and support is needed', $data['students'][0]['reasons'][0]['text']);
        $this->getJson($this->url('attention?class_id=2'))->assertOk()->assertJsonPath('data.students', []);
    }

    public function test_attendance_analysis(): void
    {
        $this->fill();
        $data = $this->getJson($this->url('attendance'))->assertOk()->json('data');
        $this->assertEquals(['present' => 5, 'absent' => 2, 'leave' => 1, 'days' => 8, 'percent' => 62.5], $data['total']);
        $this->assertSame(['Class 1'], array_column($data['classes'], 'name'));
        // 1, 2, 3 and 6 October 2025 are Wednesday, Thursday, Friday and Monday.
        $this->assertSame([1, 3, 4, 5], array_column($data['weekdays'], 'weekday'));
        $this->assertSame([1, ['Hamza Hussain']], [$data['low_count'], array_column($data['low'], 'name')]);
        $this->getJson($this->url('attendance?class_id=2'))->assertOk()->assertJsonPath('data.total.days', 0)->assertJsonPath('data.total.percent', null);
    }

    public function test_the_period_and_the_permission_are_checked(): void
    {
        $this->getJson($this->url('students/1?from=2024-01-01'))->assertUnprocessable()->assertJsonValidationErrors('from');
        $this->getJson($this->url('students/1?from=2025-10-02&to=2025-10-01'))->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->getJson($this->url('students/999'))->assertNotFound();

        $this->actingAs($this->userWithPermissions(['students.index', 'student-reviews.make']));
        foreach (['students/1', 'classes/1', 'classes/1/students', 'classes/1/subjects/1', 'attention', 'attendance'] as $path) {
            $this->getJson($this->url($path))->assertForbidden();
        }
    }

    public function test_a_school_without_the_module_has_no_reports(): void
    {
        $info = tenancy()->tenant->system_info;
        $info['allowed_module_permissions'] = ['students.index'];
        tenancy()->tenant->fill(['system_info' => $info])->save();
        $this->getJson($this->url('students/1'))->assertForbidden();
    }

    public function test_a_bigger_class_does_not_need_more_queries(): void
    {
        [, $second] = $this->fill();
        $count = function (): int {
            DB::connection('tenant')->flushQueryLog();
            DB::connection('tenant')->enableQueryLog();
            $this->getJson($this->url('classes/1/students'))->assertOk();

            return count(DB::connection('tenant')->getQueryLog());
        };
        $count(); // fills the permission cache
        $before = $count();
        $row = (array) DB::table('students')->find(1);
        unset($row['id']);
        for ($i = 0; $i < 38; $i++) {
            $id = DB::table('students')->insertGetId(['name' => "Student {$i}", 'gr_no' => "X-{$i}"] + $row);
            DB::table('academic_session_history')->insert(['student_id' => $id, 'academic_session_id' => 1, 'class_id' => 1, 'created_by' => 1]);
            $this->attend($id, '2025-10-01', true);
            $this->review($id, '2025-10-01', 3);
            $more[$id] = 25;
        }
        $this->marks($this->exam('Extra', '2025-10-08'), 1, $more);
        $this->assertSame($before, $count());
        $this->assertCount(40, $this->getJson($this->url('classes/1/students'))->json('data.students'));
    }

    public function test_the_school_can_change_the_rules(): void
    {
        $this->fill();
        $this->actingAs($this->userWithPermissions(['student-performance.index', 'system-setting.index', 'system-setting.update']));
        $url = $this->tenantUrl('spa-api/v1/settings/performance');
        $rules = $this->getJson($url)->assertOk()->json('data');
        $this->assertSame(50, $rules['student_weights']['exams']);
        $input = array_intersect_key($rules, array_flip(['student_weights', 'subject_weights', 'teacher_weights', 'employee_weights', 'bands', 'subjects', 'attendance']));

        $this->putJson($url, ['student_weights' => ['exams' => 60] + $input['student_weights']] + $input)->assertUnprocessable()->assertJsonValidationErrors('student_weights');
        $this->putJson($url, ['bands' => ['good' => 90] + $input['bands']] + $input)->assertUnprocessable()->assertJsonValidationErrors('bands.good');

        $new = ['student_weights' => ['exams' => 100, 'quizzes' => 0, 'attendance' => 0, 'reviews' => 0]] + $input;
        $this->putJson($url, $new)->assertOk()->assertJsonPath('data.student_weights.exams', 100)->assertJsonPath('data.pass_mark', 40);
        $this->app->forgetInstance(\App\Services\Performance\PerformanceSettings::class);
        $this->getJson($this->url('students/1'))->assertOk()->assertJsonPath('data.student.score', 81);
        $this->assertSame(50, config('performance.student_weights.exams'), 'The defaults stay as they are for other schools');

        $this->actingAs($this->userWithPermissions(['system-setting.index']));
        $this->putJson($url, $new)->assertForbidden();
    }
}
