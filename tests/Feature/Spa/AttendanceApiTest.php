<?php

namespace Tests\Feature\Spa;

use App\Jobs\SendAttendanceJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TenantTestCase;

/**
 * Attendance and leave. Demo: today is Monday 20 Oct 2025; Class 1 has Ali Tariq (1) and Hamza Hussain (3),
 * marked present and absent today; the session runs Apr 2025 to Mar 2026.
 */
class AttendanceApiTest extends TenantTestCase
{
    private function as(array $permissions)
    {
        return $this->actingAs($this->userWithPermissions($permissions));
    }

    private function url(string $path): string
    {
        return $this->tenantUrl('spa-api/v1/' . $path);
    }

    public function test_the_day_sheet_shows_marks_and_refuses_days_without_school(): void
    {
        $this->as(['student-attendance.make'])->getJson($this->url('attendance/students?date=2025-10-20&class_id=1'))
            ->assertOk()
            ->assertJsonCount(2, 'data.people')
            ->assertJsonPath('data.people.0.name', 'Ali Tariq')
            ->assertJsonPath('data.people.0.status', 'present')
            ->assertJsonPath('data.people.1.status', 'absent')
            ->assertJsonPath('data.people.1.leave', null);

        $user = $this->userWithPermissions(['student-attendance.make']);
        foreach (['2025-10-18' => 'closed on Saturday', '2025-10-21' => 'not come yet', '2025-03-03' => 'academic session'] as $date => $message) {
            $this->actingAs($user)->getJson($this->url("attendance/students?date={$date}&class_id=1"))
                ->assertStatus(422)->assertJsonValidationErrors('date')
                ->assertJsonFragment(['errors' => ['date' => [collect(['closed on Saturday' => 'The school is closed on Saturday and Sunday, so no attendance is taken.', 'not come yet' => 'Attendance cannot be taken for a day that has not come yet.', 'academic session' => 'Choose a day in the academic session you are working in.'])[$message]]]]);
        }

        $this->as(['student-attendance.index'])->getJson($this->url('attendance/students?date=2025-10-20&class_id=1'))->assertForbidden();
    }

    public function test_saving_marks_and_notifying_only_for_present(): void
    {
        Queue::fake();
        $user = $this->userWithPermissions(['student-attendance.make']);

        $this->actingAs($user)->putJson($this->url('attendance/students'), [
            'date' => '2025-10-17', 'class_id' => 1,
            'records' => [['id' => 1, 'status' => 'present'], ['id' => 3, 'status' => 'absent']],
        ])->assertOk()->assertJsonPath('data.people.0.status', 'present')->assertJsonPath('data.people.1.status', 'absent');

        $this->assertDatabaseHas('student_attendances', ['student_id' => 1, 'date' => '2025-10-17', 'status' => 1, 'user_id' => $user->id], 'tenant');
        Queue::assertPushed(SendAttendanceJob::class, 1);
        Queue::assertPushed(SendAttendanceJob::class, fn ($job) => $job->name === 'Ali Tariq');

        // Changing a mark sends nothing more; null removes it.
        $this->actingAs($user)->putJson($this->url('attendance/students'), [
            'date' => '2025-10-17', 'class_id' => 1,
            'records' => [['id' => 1, 'status' => 'absent'], ['id' => 3, 'status' => null]],
        ])->assertOk()->assertJsonPath('data.people.0.status', 'absent')->assertJsonPath('data.people.1.status', null);
        Queue::assertPushed(SendAttendanceJob::class, 1);
        $this->assertDatabaseMissing('student_attendances', ['student_id' => 3, 'date' => '2025-10-17'], 'tenant');

        // Sara is in Class 2; "leave" needs a leave.
        $this->actingAs($user)->putJson($this->url('attendance/students'), [
            'date' => '2025-10-17', 'class_id' => 1, 'records' => [['id' => 2, 'status' => 'present']],
        ])->assertStatus(422)->assertJsonValidationErrors('records.0.id');
        $this->actingAs($user)->putJson($this->url('attendance/students'), [
            'date' => '2025-10-17', 'class_id' => 1, 'records' => [['id' => 3, 'status' => 'leave']],
        ])->assertStatus(422)->assertJsonValidationErrors('records.0.status');
    }

    public function test_leave_links_attendance_and_cannot_overlap(): void
    {
        Queue::fake();
        $user = $this->userWithPermissions(['attendance-leave.index', 'attendance-leave.make', 'attendance-leave.edit', 'attendance-leave.delete', 'student-attendance.make']);
        $this->actingAs($user)->putJson($this->url('attendance/students'), [
            'date' => '2025-10-17', 'class_id' => 1, 'records' => [['id' => 3, 'status' => 'absent']],
        ])->assertOk();

        $id = $this->actingAs($user)->postJson($this->url('attendance/leaves'), [
            'type' => 'student', 'person_id' => 3, 'from_date' => '2025-10-16', 'to_date' => '2025-10-17', 'remarks' => 'Fever',
        ])->assertCreated()
            ->assertJsonPath('data.person.name', 'Hamza Hussain')
            ->assertJsonPath('data.days', 2)
            ->json('data.id');

        $this->actingAs($user)->getJson($this->url('attendance/students?date=2025-10-17&class_id=1'))
            ->assertJsonPath('data.people.1.status', 'leave')
            ->assertJsonPath('data.people.1.leave.remarks', 'Fever');

        $this->actingAs($user)->postJson($this->url('attendance/leaves'), [
            'type' => 'student', 'person_id' => 3, 'from_date' => '2025-10-17', 'to_date' => '2025-10-20', 'remarks' => 'Again',
        ])->assertStatus(422)->assertJsonValidationErrors('from_date');
        $this->actingAs($user)->postJson($this->url('attendance/leaves'), [
            'type' => 'employee', 'person_id' => 1, 'from_date' => '2025-10-17', 'to_date' => '2025-10-17', 'remarks' => 'x',
        ])->assertStatus(422)->assertJsonValidationErrors('person_id');

        $this->actingAs($user)->putJson($this->url("attendance/leaves/{$id}"), [
            'from_date' => '2025-10-14', 'to_date' => '2025-10-16', 'remarks' => 'Fever, longer',
        ])->assertOk()->assertJsonPath('data.days', 3);
        $this->assertSame(null, DB::connection('tenant')->table('student_attendances')->where(['student_id' => 3, 'date' => '2025-10-17'])->value('leave_id'));

        $this->actingAs($user)->getJson($this->url('attendance/leaves?filter[type]=student&filter[when]=past&search=hamza'))
            ->assertOk()->assertJsonPath('meta.total', 1);
        $this->actingAs($user)->getJson($this->url('attendance/leaves?filter[type]=teacher'))->assertJsonPath('meta.total', 0);
        $this->actingAs($user)->getJson($this->url('attendance/leaves?filter[when]=current'))->assertJsonPath('meta.total', 0);

        $this->actingAs($user)->deleteJson($this->url("attendance/leaves/{$id}"))->assertNoContent();
        $this->assertDatabaseMissing('attendance_leaves', ['id' => $id], 'tenant');
    }

    public function test_monthly_report_and_staff_attendance(): void
    {
        $this->as(['student-attendance.report'])->getJson($this->url('attendance/students/report?month=2025-10&class_id=1'))
            ->assertOk()
            ->assertJsonCount(31, 'data.days')
            ->assertJsonPath('data.days.17.weekend', true)
            ->assertJsonPath('data.people.0.marks.20', 'present')
            ->assertJsonPath('data.people.0.present', 1)
            ->assertJsonPath('data.people.1.absent', 1);
        $this->as(['student-attendance.report'])->getJson($this->url('attendance/students/report?month=2026-05&class_id=1'))
            ->assertStatus(422)->assertJsonValidationErrors('month');

        Queue::fake();
        $user = $this->userWithPermissions(['teacher-attendance.make', 'teacher-attendance.report', 'employee-attendance.make']);
        // Staff attendance can be taken on a Saturday.
        $this->actingAs($user)->putJson($this->url('attendance/teachers'), [
            'date' => '2025-10-18', 'records' => [['id' => 1, 'status' => 'present']],
        ])->assertOk()->assertJsonPath('data.people.0.name', 'Ayesha Siddiqui')->assertJsonPath('data.people.0.detail', 'Mathematics');
        $this->actingAs($user)->getJson($this->url('attendance/teachers/report?month=2025-10'))
            ->assertJsonPath('data.people.0.marks.18', 'present');
        // The demo's only employee is the developer record, which is never listed.
        $this->actingAs($user)->getJson($this->url('attendance/employees?date=2025-10-20'))->assertOk()->assertJsonCount(0, 'data.people');
    }

    public function test_people_lookups(): void
    {
        $this->as([])->getJson($this->url('lookups/students'))
            ->assertOk()->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.name', 'Ali Tariq')
            ->assertJsonPath('data.0.detail', 'GR-101 · Class 1');
        $this->as([])->getJson($this->url('lookups/employees'))->assertOk()->assertJsonCount(0, 'data');
    }
}
