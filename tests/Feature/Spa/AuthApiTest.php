<?php

namespace Tests\Feature\Spa;

use App\Model\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TenantTestCase;

/** Session login for the new screens: POST /spa-api/v1/auth/... on the school's domain. */
class AuthApiTest extends TenantTestCase
{
    private function login(array $data)
    {
        return $this->postJson($this->tenantUrl('spa-api/v1/auth/login'), $data);
    }

    public function test_staff_can_log_in_by_name_and_get_their_profile(): void
    {
        $this->login(['login' => 'developer', 'password' => '123456'])
            ->assertOk()
            ->assertJsonPath('data.user.name', 'developer')
            ->assertJsonPath('data.user.is_developer', true)
            ->assertJsonPath('data.school.id', self::TENANT_ID)
            ->assertJsonPath('data.academic_session.id', 1)
            ->assertJsonPath('data.academic_session.start', '2025-04-01');

        $this->assertAuthenticatedAs($this->developer());
    }

    public function test_staff_can_log_in_by_email(): void
    {
        $this->login(['login' => 'admin@admin.com', 'password' => '123456'])
            ->assertOk()
            ->assertJsonPath('data.user.name', 'admin');
    }

    public function test_long_passwords_are_accepted(): void
    {
        // The legacy form refused passwords longer than 12 characters (bug B11).
        $user = $this->userWithPermissions(['dashboard'], ['password' => Hash::make('a-much-longer-passphrase')]);

        $this->login(['login' => $user->name, 'password' => 'a-much-longer-passphrase'])->assertOk();
    }

    public function test_wrong_password_gets_a_validation_error_and_no_session(): void
    {
        $this->login(['login' => 'developer', 'password' => 'wrong-pass'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('login');

        $this->assertGuest();
    }

    public function test_missing_fields_get_validation_errors(): void
    {
        $this->login([])->assertStatus(422)->assertJsonValidationErrors(['login', 'password']);
    }

    public function test_inactive_account_cannot_log_in(): void
    {
        $user = $this->userWithPermissions(['dashboard'], ['active' => 0]);

        $this->login(['login' => $user->name, 'password' => 'secret123'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('login');
        $this->assertGuest();
    }

    public function test_guardian_accounts_cannot_use_the_staff_screens(): void
    {
        $user = $this->userWithPermissions([], ['user_type' => 'guardian']);

        $this->login(['login' => $user->name, 'password' => 'secret123'])->assertStatus(422);
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_per_account(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->login(['login' => 'developer', 'password' => 'wrong-pass'])->assertStatus(422);
        }

        $this->login(['login' => 'developer', 'password' => '123456'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_per_address_across_accounts(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->login(['login' => "nobody{$i}", 'password' => 'wrong-pass'])->assertStatus(422);
        }

        $this->login(['login' => 'developer', 'password' => '123456'])->assertStatus(429);
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs($this->developer())
            ->postJson($this->tenantUrl('spa-api/v1/auth/logout'))
            ->assertNoContent();

        $this->assertGuest();
    }

    public function test_guests_get_401_json_not_a_redirect(): void
    {
        $this->getJson($this->tenantUrl('spa-api/v1/me'))
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Unauthenticated.']);

        // Even without an Accept header, the SPA API never redirects to the login page.
        $this->get($this->tenantUrl('spa-api/v1/me'))->assertStatus(401);
    }

    public function test_forgot_password_gives_the_same_answer_for_unknown_emails(): void
    {
        $known = $this->postJson($this->tenantUrl('spa-api/v1/auth/forgot-password'), ['email' => 'admin@admin.com'])
            ->assertOk()->json('message');
        $unknown = $this->postJson($this->tenantUrl('spa-api/v1/auth/forgot-password'), ['email' => 'nobody@example.test'])
            ->assertOk()->json('message');

        $this->assertSame($known, $unknown);
        $this->assertCount(1, app('mail.manager')->mailer('array')->getSymfonyTransport()->messages());
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::where('name', 'admin')->firstOrFail();
        $token = Password::createToken($user);

        $this->postJson($this->tenantUrl('spa-api/v1/auth/reset-password'), [
            'token' => $token,
            'email' => 'admin@admin.com',
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ])->assertOk();

        $this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));
    }

    public function test_reset_with_a_bad_token_is_refused(): void
    {
        $this->postJson($this->tenantUrl('spa-api/v1/auth/reset-password'), [
            'token' => 'not-a-token',
            'email' => 'admin@admin.com',
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_spa_shell_is_served_for_any_app_path(): void
    {
        $this->get($this->tenantUrl('app'))->assertOk()->assertSee('id="app"', false);
        $this->get($this->tenantUrl('app/students/12/edit'))->assertOk()->assertSee('id="app"', false);
    }
}
