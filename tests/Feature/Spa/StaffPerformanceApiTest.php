<?php

namespace Tests\Feature\Spa;

use App\Model\StaffAppraisal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TenantTestCase;

/** The teacher and employee reports. Teacher 1 has every subject and both classes; the tests give Urdu of class 1 (3) to a second teacher. */
class StaffPerformanceApiTest extends TenantTestCase
{
    private int $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->userWithPermissions(['staff-performance.index']));
        $this->other = DB::table('teachers')->insertGetId(['name' => 'Bilal Ahmed', 'gender' => 'Male', 'salary' => '1', 'subject' => 'Urdu', 'date_of_joining' => '2023-01-01', 'created_by' => 1]);
        DB::table('subjects')->where('id', 3)->update(['teacher_id' => $this->other]);
        DB::table('exams')->update(['active' => 0]);
        DB::table('employees')->insert(['id' => 2, 'name' => 'Rabia Noor', 'religion' => 'Islam', 'gender' => 'Female', 'role' => 'Librarian', 'salary' => 1, 'img_dir' => '', 'img_url' => '', 'phone' => '0300', 'date_of_joining' => '2021-03-15', 'created_by' => 1]);
    }

    private function url(string $path): string
    {
        return $this->tenantUrl("spa-api/v1/performance/{$path}");
    }

    /** @param array<int, array<int, float>> $marks Out of 50, by subject and student. */
    private function exam(string $name, string $date, array $marks): void
    {
        $exam = DB::table('exams')->insertGetId(['category_id' => 1, 'academic_session_id' => 1, 'name' => $name, 'start_date' => $date, 'end_date' => $date, 'active' => 1, 'created_by' => 1]);
        foreach ($marks as $subject => $students) {
            $sheet = DB::table('subject_result_attributes')->insertGetId(['subject_id' => $subject, 'exam_id' => $exam, 'class_id' => 1, 'total_marks' => 50, 'attributes' => '[]', 'created_at' => now(), 'updated_at' => now()]);
            foreach ($students as $student => $mark) {
                DB::table('student_results')->insert(['exam_id' => $exam, 'subject_id' => $subject, 'subject_result_attribute_id' => $sheet, 'exam_remark_id' => 0, 'student_id' => $student, 'created_by' => 1,
                    'obtain_marks' => json_encode([['name' => 'Theory', 'marks' => $mark, 'attendance' => true]]), 'total_obtain_marks' => $mark]);
            }
        }
    }

    private function appraise(string $kind, int $id, string $date, int $rating, ?string $comment = null): void
    {
        StaffAppraisal::create(['person_type' => $kind, 'person_id' => $id, 'academic_session_id' => 1, 'date' => $date, 'ratings' => array_map(fn () => $rating, StaffAppraisal::POINTS[$kind]), 'comment' => $comment, 'created_by' => 1]);
    }

    public function test_a_teachers_report_puts_their_work_together(): void
    {
        $this->exam('Assessment', '2025-06-02', [1 => [1 => 40, 3 => 30], 2 => [1 => 40, 3 => 30], 3 => [1 => 30, 3 => 20]]);
        $this->exam('Half yearly', '2025-10-06', [1 => [1 => 45, 3 => 35], 3 => [1 => 30, 3 => 10]]); // Mathematics is missing.
        foreach (['2025-10-01' => [1, null], '2025-10-02' => [1, null], '2025-10-03' => [0, 5], '2025-10-06' => [0, null]] as $date => [$status, $leave]) {
            DB::table('teacher_attendances')->insert(['teacher_id' => 1, 'date' => $date, 'status' => $status, 'leave_id' => $leave, 'user_id' => 1]);
        }
        DB::table('quizzes')->insert(['id' => (string) Str::uuid(), 'title' => 'Quiz', 'class_id' => 1, 'subject_id' => 1, 'teacher_id' => 1, 'academic_session_id' => 1, 'date' => '2025-09-01', 'total_marks' => '10']);
        foreach ([1, 3] as $student) {
            DB::table('student_reviews')->insert(['student_id' => $student, 'academic_session_id' => 1, 'class_id' => 1, 'month' => '2025-09-01', 'participation' => 3, 'homework' => 3, 'behaviour' => 3, 'effort' => 3, 'punctuality' => 3, 'created_by' => 1]);
        }
        $this->appraise('teacher', 1, '2025-06-10', 4, 'Good start.');
        $this->appraise('teacher', 1, '2025-10-10', 5);
        $this->appraise('teacher', $this->other, '2025-10-10', 1);

        $staff = $this->getJson($this->url('teachers/1'))->assertOk()->assertJsonPath('data.period.from', '2025-04-01')->json('data.staff');
        $this->assertSame(['id' => 1, 'kind' => 'teacher', 'name' => 'Ayesha Siddiqui', 'job' => 'Mathematics', 'joined' => '2022-08-01', 'photo_url' => null], $staff['person']);
        $this->assertSame([2, 1, 1, 50], [$staff['attendance']['present'], $staff['attendance']['absent'], $staff['attendance']['leave'], (int) $staff['attendance']['percent']]);
        $this->assertSame([4.5, 2, 'Good start.'], [$staff['appraisal']['average'], $staff['appraisal']['count'], $staff['appraisal']['comment']['text']]);

        // English 75%, Mathematics 70%, beside Urdu of the other teacher (45%).
        $subjects = collect($staff['teaching']['subjects'])->keyBy('name');
        $this->assertEquals([75, 45, 100, 70, 80], [$subjects['English']['average'], $subjects['English']['others'], $subjects['English']['pass_rate'], $subjects['English']['before'], $subjects['English']['now']]);
        $this->assertEquals([70, 45, null], [$subjects['Mathematics']['average'], $subjects['Mathematics']['others'], $subjects['Mathematics']['before']]);
        $this->assertSame(1, $staff['teaching']['periods']);

        // Marks: English twice and Mathematics once of four; class 2 sat no exam. One subject of five has a quiz. Class 1 is rated, class 2 is not.
        $this->assertSame(['done' => 3, 'expected' => 4, 'missing' => [['exam' => 'Half yearly', 'subject' => 'Mathematics', 'class' => 'Class 1']]], $staff['records']['marks']);
        $this->assertSame([1, 1, 5], [$staff['records']['quizzes']['held'], $staff['records']['quizzes']['done'], $staff['records']['quizzes']['expected']]);
        $this->assertSame(['done' => 2, 'expected' => 4], $staff['records']['reviews']);
        $this->assertSame(48.3, $staff['records']['percent']);
        // Appraisal 90 × 40, attendance 50 × 25, results 100 × 25, records 48.3 × 10.
        $this->assertSame([78, 'good'], [$staff['score'], $staff['band']]);
        $this->assertContains('Marks are not entered for Mathematics (Class 1) in Half yearly.', array_column($staff['remarks']['concerns'], 'text'));

        // The other teacher is measured the same way round, and their own class list is empty.
        $other = $this->getJson($this->url("teachers/{$this->other}"))->assertOk()->json('data.staff');
        $this->assertEquals([45, 72.5], [$other['teaching']['average'], $other['teaching']['others']]);
        $this->assertNull($other['records']['reviews']);
        $this->assertSame('needs_support', $other['band']);
    }

    public function test_missing_data_is_not_a_low_score(): void
    {
        $staff = $this->getJson($this->url('teachers/1'))->assertOk()->json('data.staff');
        $this->assertSame([null, null, null, null], [$staff['score'], $staff['band'], $staff['attendance'], $staff['appraisal']]);
        $this->assertSame(['percent' => null, 'marks' => null, 'quizzes' => null, 'reviews' => null], $staff['records']);
        $this->assertSame([], $staff['remarks']['concerns']);
    }

    public function test_an_employees_report_has_attendance_and_the_appraisal_only(): void
    {
        DB::table('employee_attendances')->insert(['employee_id' => 2, 'date' => '2025-10-01', 'status' => 1, 'user_id' => 1]);
        $this->appraise('employee', 2, '2025-10-10', 4);
        $staff = $this->getJson($this->url('employees/2'))->assertOk()->json('data.staff');
        $this->assertSame([90, 'excellent', 'Librarian', null, null], [$staff['score'], $staff['band'], $staff['person']['job'], $staff['teaching'], $staff['records']]);

        $before = $this->getJson($this->url('employees/2?from=2025-04-01&to=2025-09-30'))->assertOk()->json('data.staff');
        $this->assertNull($before['score'], 'Appraisals and attendance outside the dates do not count');
        $this->getJson($this->url('employees/1'))->assertNotFound();
        $this->getJson($this->url('employees/999'))->assertNotFound();
        $this->getJson($this->url('employees/2?to=2027-01-01'))->assertUnprocessable();
    }

    public function test_the_overviews_list_everyone_who_had_joined(): void
    {
        $late = DB::table('teachers')->insertGetId(['name' => 'New Teacher', 'gender' => 'Male', 'salary' => '1', 'date_of_joining' => '2025-12-01', 'created_by' => 1]);
        $this->exam('Assessment', '2025-06-02', [1 => [1 => 40, 3 => 30], 3 => [1 => 30, 3 => 20]]);
        $data = $this->getJson($this->url('teachers'))->assertOk()->assertJsonPath('data.kind', 'teacher')->assertJsonPath('data.appraised', 0)->json('data');
        $people = collect($data['people'])->keyBy('person.name');
        $this->assertFalse($people->contains('person.id', $late));
        $this->assertEquals([70, 50, 1], [$people['Ayesha Siddiqui']['average'], $people['Ayesha Siddiqui']['others'], $people['Ayesha Siddiqui']['periods']]);
        $this->assertSame($people->whereNotNull('score')->count(), array_sum(array_column($data['bands'], 'count')));

        $this->assertSame(['Rabia Noor'], array_column(array_column($this->getJson($this->url('employees'))->assertOk()->json('data.people'), 'person'), 'name'));
    }

    public function test_more_teachers_do_not_mean_more_queries(): void
    {
        $this->appraise('teacher', 1, '2025-10-10', 3);
        $count = function () {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->getJson($this->url('teachers'))->assertOk();

            return count(DB::getQueryLog());
        };
        $count();
        $few = $count();
        foreach (range(1, 20) as $i) {
            $id = DB::table('teachers')->insertGetId(['name' => "Teacher {$i}", 'gender' => 'Male', 'salary' => '1', 'date_of_joining' => '2023-01-01', 'created_by' => 1]);
            DB::table('subjects')->insert(['name' => "Subject {$i}", 'book' => "Book {$i}", 'examinable' => 1, 'class_id' => 1, 'teacher_id' => $id, 'created_by' => 1]);
            $this->appraise('teacher', $id, '2025-10-10', 3);
        }
        $this->assertSame($few, $count());
    }

    public function test_only_with_the_permission(): void
    {
        $this->actingAs($this->userWithPermissions(['student-performance.index', 'staff-appraisals.make']));
        foreach (['teachers', 'teachers/1', 'employees', 'employees/2'] as $path) {
            $this->getJson($this->url($path))->assertForbidden();
        }
    }
}
