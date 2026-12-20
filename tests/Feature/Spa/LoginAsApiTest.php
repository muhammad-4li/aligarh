<?php

namespace Tests\Feature\Spa;

use App\Model\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TenantTestCase;

/** "Log in as" another staff user and back (D36, B44). Demo: developer 1, admin 2. */
class LoginAsApiTest extends TenantTestCase
{
    private function url(string $path): string
    {
        return $this->tenantUrl('spa-api/v1/' . $path);
    }

    private function teacher(array $attributes = []): User
    {
        $user = User::create(array_merge([
            'name' => 'ayesha', 'email' => 'ayesha.login@demo.test', 'password' => Hash::make('secret123'), 'user_type' => 'teacher',
            'foreign_id' => 1, 'active' => 1, 'academic_session' => 1, 'allow_session' => ['1'], 'settings' => ['skin_config' => ['nav_collapse' => '']],
        ], $attributes));
        $user->syncRoles(['Teacher']);

        return $user;
    }

    public function test_an_admin_acts_as_a_teacher_and_comes_back(): void
    {
        $teacher = $this->teacher();
        $admin = User::query()->findOrFail(2);
        $this->actingAs($admin);

        $this->postJson($this->url("users/{$teacher->id}/login-as"))->assertOk()
            ->assertJsonPath('data.user.name', 'ayesha')->assertJsonPath('data.acting_for.id', 2);
        $this->assertSame($teacher->id, auth()->id());
        $this->getJson($this->url('me'))->assertOk()->assertJsonPath('data.acting_for.name', $admin->name);
        // While acting as someone, starting another one is refused.
        $this->postJson($this->url('users/2/login-as'))->assertStatus(403);

        $this->postJson($this->url('me/back'))->assertOk()->assertJsonPath('data.user.id', 2)->assertJsonPath('data.acting_for', null);
        $this->assertSame(2, auth()->id());
        $this->postJson($this->url('me/back'))->assertUnprocessable();
    }

    public function test_the_developer_account_and_switched_off_or_own_sign_ins_are_refused(): void
    {
        $this->actingAs(User::query()->findOrFail(2));
        $this->postJson($this->url('users/1/login-as'))->assertNotFound();
        $this->postJson($this->url('users/2/login-as'))->assertUnprocessable()->assertJsonValidationErrors('user');
        $off = $this->teacher(['active' => 0]);
        $this->postJson($this->url("users/{$off->id}/login-as"))->assertUnprocessable()->assertJsonValidationErrors('user');

        $this->assertSame(2, auth()->id());

        // The classic screen no longer lets anyone become the developer account (B44).
        $this->actingAs($this->developer());
        $this->get($this->tenantUrl('users/login/1'))->assertNotFound();
    }

    public function test_only_roles_with_the_permission_may_do_it(): void
    {
        $target = $this->teacher();
        $other = $this->teacher(['name' => 'second', 'email' => 'second@demo.test']);
        $this->actingAs($other);
        $this->postJson($this->url("users/{$target->id}/login-as"))->assertForbidden();
        $this->assertContains('users.login.as', DB::connection('tenant')->table('permissions')->pluck('name')->all());
    }
}
