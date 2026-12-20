<?php

namespace Tests\Feature\Api;

use App\Model\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TenantTestCase;

/**
 * Guardian app API (Passport tokens stored in each school's database).
 */
class MobileApiTest extends TenantTestCase
{
    private function guardianUser(array $attributes = []): User
    {
        $guardian = DB::table('guardians')->orderBy('id')->first();

        return User::create(array_merge([
            'name' => 'tariq.guardian',
            'email' => 'tariq@example.test',
            'password' => Hash::make('secret123'),
            'user_type' => 'guardian',
            'foreign_id' => $guardian->id,
            'active' => 1,
            'academic_session' => 1,
            'allow_session' => ['1'],
            'settings' => ['skin_config' => ['nav_collapse' => '']],
        ], $attributes));
    }

    public function test_guardian_logs_in_and_uses_the_token(): void
    {
        $this->guardianUser();

        $token = $this->postJson($this->tenantUrl('api/guardian/login'), [
            'user_id' => 'tariq.guardian',
            'password' => 'secret123',
        ])->assertOk()->assertJsonPath('User.Profile.name', 'Tariq Mehmood')->json('token');

        $this->assertNotEmpty($token);

        $this->getJson($this->tenantUrl('api/guardian/user'), ['Authorization' => "Bearer {$token}"])
            ->assertOk()
            ->assertJsonPath('Profile.name', 'Tariq Mehmood');
    }

    public function test_wrong_password_is_refused(): void
    {
        $this->guardianUser();

        $this->postJson($this->tenantUrl('api/guardian/login'), [
            'user_id' => 'tariq.guardian',
            'password' => 'wrongpass1',
        ])->assertStatus(401)->assertJsonPath('error', 'unauthorized');
    }

    public function test_inactive_guardian_is_refused(): void
    {
        $this->guardianUser(['active' => 0]);

        $this->postJson($this->tenantUrl('api/guardian/login'), [
            'user_id' => 'tariq.guardian',
            'password' => 'secret123',
        ])->assertStatus(401);
    }

    public function test_api_without_token_is_refused(): void
    {
        $this->getJson($this->tenantUrl('api/guardian/user'))->assertStatus(401);
        $this->getJson($this->tenantUrl('api/tms/user'))->assertStatus(401);
    }

    /** Signs in as Tariq (guardian 1: Ali Tariq and Sara Tariq) and returns the auth header. */
    private function signInGuardian(): array
    {
        $this->guardianUser();
        $token = $this->postJson($this->tenantUrl('api/guardian/login'), ['user_id' => 'tariq.guardian', 'password' => 'secret123'])->json('token');

        return ['Authorization' => "Bearer {$token}"];
    }

    private function signInTeacher(): array
    {
        User::create([
            'name' => 'ayesha.teacher', 'email' => 'ayesha.tms@example.test', 'password' => Hash::make('secret123'), 'user_type' => 'teacher',
            'foreign_id' => 1, 'active' => 1, 'academic_session' => 1, 'allow_session' => ['1'], 'settings' => ['skin_config' => ['nav_collapse' => '']],
        ]);
        $token = $this->postJson($this->tenantUrl('api/tms/login'), ['user_id' => 'ayesha.teacher', 'password' => 'secret123'])
            ->assertOk()->assertJsonPath('User.name', 'ayesha.teacher')->json('token');

        return ['Authorization' => "Bearer {$token}"];
    }

    private function api(string $path): string
    {
        return $this->tenantUrl('api/' . $path);
    }

    public function test_a_guardian_sees_their_own_children(): void
    {
        $auth = $this->signInGuardian();

        $names = collect($this->postJson($this->api('guardian/students'), [], $auth)->assertOk()->json('students'))->pluck('name')->all();
        $this->assertSame(['Ali Tariq', 'Sara Tariq'], $names);
        $this->postJson($this->api('guardian/students'), ['guardian_id' => 1], $auth)->assertOk()->assertJsonCount(2, 'students');

        $this->getJson($this->api('guardian/attendance/1'), $auth)->assertOk()->assertJsonPath('message', 'Attendance fetched successfully.');
        $this->postJson($this->api('guardian/exams'), ['student_id' => 1, 'session_id' => 1], $auth)->assertOk()->assertJsonPath('0.name', 'First Term Exam');
        $this->postJson($this->api('guardian/fee'), ['student_id' => 1], $auth)->assertOk()->assertJsonPath('student_id', 1);
        $this->postJson($this->api('guardian/student-invoices'), ['student_id' => 1], $auth)->assertOk()->assertJsonPath('student_id', 1);
        $this->getJson($this->api('guardian/quiz/1'), $auth)->assertOk()->assertJsonPath('data', []);
        $this->postJson($this->api('guardian/student-profile'), ['id' => 1], $auth)->assertOk()->assertJsonCount(5, 'Profile.WeekAttendance');
        $this->getJson($this->api('guardian/home'), $auth)->assertOk()->assertJsonCount(2, 'Students');
        $this->getJson($this->api('guardian/routines'), $auth)->assertOk()->assertJsonPath('Routines.0.subject.name', 'English');
        $this->getJson($this->api('guardian/noticeboard'), $auth)->assertOk()->assertJsonPath('data.0.title', 'Parent-teacher meeting');
    }

    public function test_a_guardian_cannot_read_another_familys_records(): void
    {
        $auth = $this->signInGuardian();
        // Hamza Hussain (3) belongs to guardian 2.
        $this->postJson($this->api('guardian/students'), ['guardian_id' => 2], $auth)->assertNotFound();
        $this->getJson($this->api('guardian/attendance/3'), $auth)->assertNotFound()->assertJsonPath('message', 'Student not found.');
        $this->postJson($this->api('guardian/exams'), ['student_id' => 3, 'session_id' => 1], $auth)->assertNotFound();
        $this->postJson($this->api('guardian/fee'), ['student_id' => 3], $auth)->assertNotFound();
        $this->postJson($this->api('guardian/student-profile'), ['id' => 3], $auth)->assertNotFound();
        $this->getJson($this->api('guardian/quiz/3'), $auth)->assertNotFound();
        $this->getJson($this->api('guardian/students/image/3'), $auth)->assertNotFound();
        $this->getJson($this->api('guardian/attendance/999'), $auth)->assertNotFound();
    }

    public function test_profile_photo_and_sign_out_no_longer_fail(): void
    {
        $auth = $this->signInGuardian();
        // Sara has no invoice yet: this month's fee is due instead of a server error.
        $this->postJson($this->api('guardian/student-profile'), ['id' => 2], $auth)->assertOk()
            ->assertJsonPath('Profile.Fees.Paid', false)->assertJsonCount(5, 'Profile.WeekAttendance');
        $this->postJson($this->api('guardian/student-profile'), [], $auth)->assertUnprocessable();

        $this->getJson($this->api('guardian/students/image/1'), $auth)->assertNotFound()->assertJsonPath('message', 'This student has no photo.');
        Storage::put('students/ali.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
        DB::table('students')->where('id', 1)->update(['image_dir' => 'students/ali.png']);
        $this->get($this->api('guardian/students/image/1'), $auth)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->getJson($this->api('guardian/home'), $auth)->assertOk()->assertJsonPath('ImagesBase64.1', fn ($image) => str_starts_with($image, 'data:image/png;base64,'));
        Storage::delete('students/ali.png');

        $this->postJson($this->api('guardian/logout'), [], $auth)->assertOk()->assertJsonPath('msg', 'Logout');
    }

    public function test_tms_marks_attendance_and_syncs_saved_scans(): void
    {
        $auth = $this->signInTeacher();
        $today = now()->toDateString();
        DB::table('student_attendances')->where('date', $today)->delete();

        $this->postJson($this->api('tms/attendance'), ['type' => 'student', 'id' => 3], $auth)->assertOk()->assertJsonPath('data.name', 'Hamza Hussain');
        $this->assertSame(1, DB::table('student_attendances')->where(['date' => $today, 'student_id' => 3, 'status' => 1])->count());
        $this->postJson($this->api('tms/attendance'), ['type' => 'xstudentx', 'id' => 3], $auth)->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->postJson($this->api('tms/attendance'), ['type' => 'teacher', 'id' => 999], $auth)->assertUnprocessable()->assertJsonValidationErrors('id');

        $this->postJson($this->api('tms/cachedata'), ['data' => ['{"type":"student","id":4}', ['type' => 'employee', 'id' => 1], 'not json', '{"type":"guardian","id":1}']], $auth)
            ->assertOk()->assertJsonPath('saved', 2)->assertJsonPath('skipped', 2);
        $this->assertSame(1, DB::table('student_attendances')->where(['date' => $today, 'student_id' => 4])->count());
        $this->assertSame(1, DB::table('employee_attendances')->where(['date' => $today, 'employee_id' => 1])->count());

        $this->getJson($this->api('tms/user'), $auth)->assertOk()->assertJsonMissingPath('User.password');
        // A TMS token does not open the guardian app's endpoints.
        $this->getJson($this->api('guardian/home'), $auth)->assertForbidden();
        $this->postJson($this->api('tms/logout'), [], $auth)->assertOk();
    }

    public function test_a_guardian_cannot_sign_in_to_tms(): void
    {
        $this->guardianUser();
        $this->postJson($this->api('tms/login'), ['user_id' => 'tariq.guardian', 'password' => 'secret123'])->assertStatus(401);
    }

    public function test_developers_can_read_the_mobile_api_document(): void
    {
        $this->actingAs($this->developer());
        $this->get($this->tenantUrl('api/documentation'))->assertOk()->assertSee('api/documentation/api-docs.json', false);
        $this->get($this->tenantUrl('api/documentation/api-docs.json'))->assertOk()->assertHeader('Content-Type', 'application/json');

        $this->actingAs(User::query()->findOrFail(2));
        $this->get($this->tenantUrl('api/documentation/api-docs.json'))->assertForbidden();
    }
}
