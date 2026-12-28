<?php

namespace Tests\Feature\Spa;

use App\Model\StoredFile;
use App\Services\Files\FileStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TenantTestCase;

/** Teachers and employees (demo: teacher Ayesha Siddiqui, employee Imran Khan). */
class StaffApiTest extends TenantTestCase
{
    private function as(array $permissions)
    {
        return $this->actingAs($this->userWithPermissions($permissions));
    }

    public function test_teacher_list_and_profile_with_what_they_teach(): void
    {
        $this->as(['teacher.index'])->getJson($this->tenantUrl('spa-api/v1/teachers?search=Ayesha'))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.subject', 'Mathematics')
            ->assertJsonPath('data.0.periods_count', DB::table('routines')->where('teacher_id', DB::table('teachers')->where('name', 'Ayesha Siddiqui')->value('id'))->count())
            ->assertJsonPath('data.0.subjects_count', DB::table('subjects')->where('teacher_id', DB::table('teachers')->where('name', 'Ayesha Siddiqui')->value('id'))->count())
            ->assertJsonStructure(['data' => [['class_teacher_of', 'qualification', 'address', 'id_card']]])
            ->assertJsonMissingPath('data.0.salary');

        $id = DB::table('teachers')->where('name', 'Ayesha Siddiqui')->value('id');
        $this->as(['teacher.profile'])->getJson($this->tenantUrl("spa-api/v1/teachers/{$id}"))
            ->assertOk()
            ->assertJsonPath('data.salary', '45000.00')
            ->assertJsonPath('data.teaches.classes.0.name', 'Class 1')
            ->assertJsonCount(6, 'data.teaches.subjects');

        $this->as(['students.index'])->getJson($this->tenantUrl('spa-api/v1/teachers'))->assertForbidden();
    }

    public function test_adding_and_editing_a_teacher(): void
    {
        $user = $this->userWithPermissions(['teacher.index', 'teacher.add', 'teacher.edit', 'teacher.profile']);
        $id = $this->actingAs($user)->postJson($this->tenantUrl('spa-api/v1/teachers'), [
            'name' => 'Bilal Ahmed', 'gender' => 'Male', 'qualification' => 'B.Ed', 'salary' => 38000,
            'subject' => 'English', 'id_card' => '42101-1234567-1', 'date_of_joining' => '2025-08-01',
        ])->assertCreated()->assertJsonPath('data.has_login', false)->json('data.id');

        $this->actingAs($user)->postJson($this->tenantUrl('spa-api/v1/teachers'), [
            'name' => 'Someone', 'gender' => 'Male', 'qualification' => 'B.Ed', 'salary' => 1, 'id_card' => '42101-1234567-1',
        ])->assertStatus(422)->assertJsonValidationErrors('id_card');

        $this->actingAs($user)->putJson($this->tenantUrl("spa-api/v1/teachers/{$id}"), [
            'name' => 'Bilal Ahmed', 'gender' => 'Male', 'qualification' => 'M.Ed', 'salary' => 40000, 'id_card' => '42101-1234567-1',
        ])->assertOk()->assertJsonPath('data.qualification', 'M.Ed')->assertJsonPath('data.salary', '40000.00');

        $this->actingAs($user)->postJson($this->tenantUrl('spa-api/v1/teachers'), ['name' => 'x', 'gender' => 'Male'])
            ->assertStatus(422)->assertJsonValidationErrors(['qualification', 'salary']);
    }

    public function test_employees_need_role_and_hide_the_developer_record(): void
    {
        $user = $this->userWithPermissions(['employee.index', 'employee.add', 'employee.edit', 'employee.profile']);
        $this->actingAs($user)->getJson($this->tenantUrl('spa-api/v1/employees'))
            ->assertOk()
            ->assertJsonMissing(['id' => 1]);

        $this->actingAs($user)->postJson($this->tenantUrl('spa-api/v1/employees'), ['name' => 'Naveed', 'gender' => 'Male', 'salary' => 25000])
            ->assertStatus(422)->assertJsonValidationErrors(['role', 'religion']);

        $this->actingAs($user)->postJson($this->tenantUrl('spa-api/v1/employees'), ['name' => 'Naveed', 'gender' => 'Male', 'salary' => 25000, 'role' => 'Driver', 'religion' => 'Islam'])
            ->assertCreated()->assertJsonPath('data.role', 'Driver')->assertJsonPath('data.photo_url', null);
        $this->actingAs($user)->getJson($this->tenantUrl('spa-api/v1/employees?search=Naveed'))->assertJsonPath('data.0.role', 'Driver');

        $this->actingAs($user)->getJson($this->tenantUrl('spa-api/v1/employees/1'))->assertNotFound();
    }

    public function test_staff_photo(): void
    {
        $id = DB::table('teachers')->where('name', 'Ayesha Siddiqui')->value('id');
        $user = $this->userWithPermissions(['teacher.index', 'teacher.edit', 'teacher.profile']);

        $this->actingAs($user)->post($this->tenantUrl("spa-api/v1/teachers/{$id}/photo"), ['photo' => UploadedFile::fake()->image('me.jpg', 1200, 1600)], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.photo_url', fn ($url) => str_contains((string) $url, "/teachers/{$id}/photo"));
        $ref = DB::table('teachers')->where('id', $id)->value('image_dir');
        $file = StoredFile::query()->findOrFail(substr($ref, strlen(FileStore::REF)));
        $this->assertSame(['demo', 'teachers'], [$file->tenant_id, $file->category]);
        Storage::disk('files')->assertExists($file->path);
        $this->actingAs($user)->get($this->tenantUrl("spa-api/v1/teachers/{$id}/photo"))->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        $this->actingAs($user)->deleteJson($this->tenantUrl("spa-api/v1/teachers/{$id}/photo"))->assertOk()->assertJsonPath('data.photo_url', null);
        Storage::disk('files')->assertMissing($file->path);
    }

    public function test_a_teachers_own_name_and_photo_come_with_their_sign_in(): void
    {
        $id = DB::table('teachers')->where('name', 'Ayesha Siddiqui')->value('id');
        $user = $this->userWithPermissions([], ['name' => 'ayesha', 'user_type' => 'teacher', 'foreign_id' => $id]);

        $this->actingAs($user)->getJson($this->tenantUrl('spa-api/v1/me'))->assertOk()
            ->assertJsonPath('data.user.full_name', 'Ayesha Siddiqui')->assertJsonPath('data.user.photo_url', null);
        $this->actingAs($user)->get($this->tenantUrl('spa-api/v1/me/photo'))->assertNotFound();

        $editor = $this->userWithPermissions(['teacher.index', 'teacher.edit', 'teacher.profile']);
        $this->actingAs($editor)->post($this->tenantUrl("spa-api/v1/teachers/{$id}/photo"), ['photo' => UploadedFile::fake()->image('me.jpg', 200, 200)], ['Accept' => 'application/json'])->assertOk();

        // Her own photo, without needing the teacher-profile permission.
        $this->actingAs($user)->getJson($this->tenantUrl('spa-api/v1/me'))->assertJsonPath('data.user.photo_url', fn ($url) => str_ends_with((string) $url, '/me/photo'));
        $this->actingAs($user)->get($this->tenantUrl('spa-api/v1/me/photo'))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }
}
