<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TenantTestCase;

/** The logged-in user's own account: GET /me, session switch, password change. */
class MeApiTest extends TenantTestCase
{
    public function test_me_lists_only_the_permissions_the_role_has(): void
    {
        $user = $this->userWithPermissions(['dashboard', 'students.index']);

        $this->actingAs($user)->getJson($this->tenantUrl('spa-api/v1/me'))
            ->assertOk()
            ->assertJsonPath('data.user.is_developer', false)
            ->assertJsonPath('data.permissions', ['dashboard', 'students.index']);
    }

    public function test_me_hides_permissions_for_modules_the_school_has_switched_off(): void
    {
        $user = $this->userWithPermissions(['dashboard', 'students.index']);
        $this->switchOffEverythingBut(['dashboard']);

        $this->actingAs($user)->getJson($this->tenantUrl('spa-api/v1/me'))
            ->assertJsonPath('data.permissions', ['dashboard']);
    }

    public function test_user_can_switch_to_an_allowed_session(): void
    {
        $second = $this->addSession('2026-2027', '2026-04-01', '2027-03-31');
        $user = $this->userWithPermissions(['user-settings.change.session'], ['allow_session' => ['1', (string) $second]]);

        $this->actingAs($user)
            ->putJson($this->tenantUrl('spa-api/v1/me/academic-session'), ['academic_session_id' => $second])
            ->assertOk()
            ->assertJsonPath('data.academic_session.id', $second)
            ->assertJsonCount(2, 'data.academic_sessions');

        $this->assertSame($second, (int) $user->fresh()->academic_session);
    }

    public function test_user_cannot_switch_to_a_session_they_are_not_allowed(): void
    {
        $second = $this->addSession('2026-2027', '2026-04-01', '2027-03-31');
        $user = $this->userWithPermissions(['user-settings.change.session']);

        $this->actingAs($user)
            ->putJson($this->tenantUrl('spa-api/v1/me/academic-session'), ['academic_session_id' => $second])
            ->assertStatus(422)
            ->assertJsonValidationErrors('academic_session_id');

        $this->assertSame(1, (int) $user->fresh()->academic_session);
    }

    public function test_switching_session_needs_the_permission(): void
    {
        $second = $this->addSession('2026-2027', '2026-04-01', '2027-03-31');
        $user = $this->userWithPermissions(['dashboard'], ['allow_session' => ['1', (string) $second]]);

        $this->actingAs($user)
            ->putJson($this->tenantUrl('spa-api/v1/me/academic-session'), ['academic_session_id' => $second])
            ->assertForbidden();
    }

    public function test_changing_password_needs_the_permission(): void
    {
        $this->actingAs($this->userWithPermissions(['dashboard']))->putJson($this->tenantUrl('spa-api/v1/me/password'), [
            'current_password' => 'secret123',
            'password' => 'a-longer-new-password',
            'password_confirmation' => 'a-longer-new-password',
        ])->assertForbidden();
    }

    public function test_user_can_change_their_password(): void
    {
        $user = $this->userWithPermissions(['user-settings.password.update']);

        $this->actingAs($user)->putJson($this->tenantUrl('spa-api/v1/me/password'), [
            'current_password' => 'secret123',
            'password' => 'a-longer-new-password',
            'password_confirmation' => 'a-longer-new-password',
        ])->assertOk();

        $this->assertTrue(Hash::check('a-longer-new-password', $user->fresh()->password));
    }

    public function test_password_change_needs_the_current_password_and_a_new_one(): void
    {
        $user = $this->userWithPermissions(['user-settings.password.update']);

        $this->actingAs($user)->putJson($this->tenantUrl('spa-api/v1/me/password'), [
            'current_password' => 'wrong',
            'password' => 'short',
            'password_confirmation' => 'other',
        ])->assertStatus(422)->assertJsonValidationErrors(['current_password', 'password']);

        $this->actingAs($user)->putJson($this->tenantUrl('spa-api/v1/me/password'), [
            'current_password' => 'secret123',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertStatus(422)->assertJsonValidationErrors('password');
    }

    public function test_the_shared_demo_account_cannot_change_its_password(): void
    {
        $user = $this->userWithPermissions(['user-settings.password.update'], ['name' => 'demo']);

        $this->actingAs($user)->putJson($this->tenantUrl('spa-api/v1/me/password'), [
            'current_password' => 'secret123',
            'password' => 'a-longer-new-password',
            'password_confirmation' => 'a-longer-new-password',
        ])->assertForbidden();
    }

    public function test_a_deactivated_user_is_signed_out_on_the_next_request(): void
    {
        $user = $this->userWithPermissions(['dashboard']);
        $this->actingAs($user);
        $user->update(['active' => 0]);

        $this->getJson($this->tenantUrl('spa-api/v1/me'))->assertStatus(401);
        $this->assertGuest();
    }

    private function addSession(string $title, string $start, string $end): int
    {
        return DB::table('academic_sessions')->insertGetId([
            'title' => $title, 'start' => $start, 'end' => $end,
        ]);
    }

    private function switchOffEverythingBut(array $permissions): void
    {
        $info = $this->tenant->system_info ?? [];
        $info['allowed_module_permissions'] = $permissions;
        $this->tenant->system_info = $info;
        $this->tenant->save();
    }
}
