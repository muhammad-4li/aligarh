<?php

namespace Tests\Feature\Spa;

use App\Model\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TenantTestCase;

/**
 * Staff sign-ins and roles. Demo: users developer (1) and admin (2, role Admin); roles Developer (1),
 * Admin (2), Employee (3), Teacher (4); teacher Ayesha Siddiqui (1) and employee Imran Khan have no sign-in.
 */
class AdminApiTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->developer());
    }

    private function url(string $path): string
    {
        return $this->tenantUrl('spa-api/v1/' . $path);
    }

    private function db()
    {
        return DB::connection('tenant');
    }

    public function test_a_teacher_gets_a_sign_in_and_it_is_changed_later(): void
    {
        $this->getJson($this->url('users'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'admin')->assertJsonPath('data.0.role.name', 'Admin');
        $this->getJson($this->url('users/options'))->assertOk()->assertJsonPath('data.teachers.0.name', 'Ayesha Siddiqui')
            ->assertJsonMissingPath('data.roles.3')->assertJsonPath('data.roles.0.name', 'Admin');

        $id = $this->postJson($this->url('users'), [
            'type' => 'teacher', 'person_id' => 1, 'name' => 'ayesha', 'email' => 'ayesha@demo.test', 'password' => 'secret12', 'password_confirmation' => 'secret12',
            'active' => true, 'role_id' => 4, 'allow_session' => [1],
        ])->assertCreated()->assertJsonPath('data.person.name', 'Ayesha Siddiqui')->assertJsonPath('data.role.name', 'Teacher')->json('data.id');

        $user = User::query()->findOrFail($id);
        $this->assertTrue(Hash::check('secret12', $user->password));
        $this->assertSame([1, $id], [(int) $user->academic_session, (int) $this->db()->table('teachers')->where('id', 1)->value('user_id')]);
        $this->getJson($this->url('users/options'))->assertJsonCount(0, 'data.teachers');

        $this->putJson($this->url("users/{$id}"), ['active' => false, 'role_id' => 3, 'allow_session' => [1], 'password' => 'newpass1', 'password_confirmation' => 'newpass1'])
            ->assertOk()->assertJsonPath('data.active', false)->assertJsonPath('data.role.name', 'Employee');
        $this->assertTrue(Hash::check('newpass1', $user->fresh()->password));
    }

    public function test_sign_ins_are_checked(): void
    {
        $this->postJson($this->url('users'), [
            'type' => 'teacher', 'person_id' => 1, 'name' => 'admin', 'email' => 'bad', 'password' => 'secret12', 'password_confirmation' => 'other',
            'active' => true, 'role_id' => 1, 'allow_session' => [],
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'password', 'role_id', 'allow_session']);

        // The developer account cannot be changed here, and nobody can switch off their own sign-in.
        $this->putJson($this->url('users/1'), ['active' => true, 'role_id' => 2, 'allow_session' => [1]])->assertNotFound();
        $this->actingAs(User::query()->findOrFail(2));
        $this->putJson($this->url('users/2'), ['active' => false, 'role_id' => 2, 'allow_session' => [1]])->assertUnprocessable()->assertJsonValidationErrors('active');

        // Without the "update password" permission a password cannot be changed.
        $editor = $this->userWithPermissions(['users.index', 'users.edit']);
        $this->actingAs($editor);
        $this->putJson($this->url('users/2'), ['active' => true, 'role_id' => 2, 'allow_session' => [1], 'password' => 'newpass1', 'password_confirmation' => 'newpass1'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_roles_get_what_their_permissions_need(): void
    {
        $this->getJson($this->url('roles'))->assertOk()->assertJsonMissing(['name' => 'Developer'])->assertJsonPath('data.0.name', 'Admin');
        $catalogue = collect($this->getJson($this->url('roles/permissions'))->assertOk()->json('data'));
        $vendors = collect($catalogue->firstWhere('module', 'Vendors & Items')['permissions']);
        $this->assertSame(['vendors.index', 'vendors.edit.post'], $vendors->firstWhere('name', 'vendors.edit')['needs']);

        $id = $this->postJson($this->url('roles'), ['name' => 'Store keeper', 'permissions' => ['vendors.edit', 'items.add']])->assertCreated()->json('data.id');
        $this->getJson($this->url("roles/{$id}"))->assertOk()
            ->assertJsonPath('data.permissions', ['items.add', 'items.index', 'vendors.edit', 'vendors.edit.post', 'vendors.index']);

        $this->putJson($this->url("roles/{$id}"), ['permissions' => ['library.index']])->assertOk()->assertJsonPath('data.permissions', ['library.index']);
        $this->putJson($this->url("roles/{$id}"), ['permissions' => ['made.up']])->assertUnprocessable()->assertJsonValidationErrors('permissions');
        $this->putJson($this->url('roles/1'), ['permissions' => []])->assertNotFound();
        $this->postJson($this->url('roles'), ['name' => 'Admin', 'permissions' => []])->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_only_a_developer_may_copy_permissions_to_every_role(): void
    {
        $this->actingAs(User::query()->findOrFail(2));
        $this->putJson($this->url('roles/3'), ['permissions' => ['library.index'], 'apply_to_all_roles' => true])->assertUnprocessable()->assertJsonValidationErrors('apply_to_all_roles');

        $this->actingAs($this->developer());
        $this->putJson($this->url('roles/3'), ['permissions' => ['library.index'], 'apply_to_all_roles' => true])->assertOk();
        $this->assertSame(1, $this->db()->table('role_has_permissions')->where('role_id', 4)->count());
        $this->assertSame($this->db()->table('permissions')->count(), $this->db()->table('role_has_permissions')->where('role_id', 1)->count());
    }

    public function test_spa_and_print_routes_are_not_permissions(): void
    {
        $this->assertSame(0, $this->db()->table('permissions')->where(fn ($query) => $query->where('name', 'like', 'spa.%')->orWhere('name', 'like', 'print.%'))->count());
    }
}
