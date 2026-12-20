<?php

namespace Tests\Feature\Smoke;

use Tests\TenantTestCase;

class AuthenticationTest extends TenantTestCase
{
    public function test_the_new_interface_is_the_default(): void
    {
        // 7.1: sign-in, the start page and reset links open the new interface (the classic files stay).
        $this->get($this->tenantUrl('login'))->assertRedirect('/app/login');
        $this->get($this->tenantUrl('app/login'))->assertOk();
        $this->get($this->tenantUrl('password/reset/abc123?email=dev%40dev.com'))->assertRedirect('/app/reset-password/abc123?email=dev%40dev.com');

        $this->actingAs($this->developer());
        $this->get($this->tenantUrl('/'))->assertRedirect('/app');
        $this->get($this->tenantUrl('login'))->assertRedirect('/app');
        $this->get($this->tenantUrl('dashboard'))->assertOk();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get($this->tenantUrl('dashboard'))->assertRedirect($this->tenantUrl('login'));
    }

    public function test_staff_can_log_in_with_name_or_email(): void
    {
        $this->post($this->tenantUrl('login'), ['userid' => 'developer', 'password' => '123456'])
            ->assertRedirect($this->tenantUrl('dashboard'));
        $this->assertAuthenticatedAs($this->developer());

        $this->post($this->tenantUrl('logout'));
        $this->get($this->tenantUrl('logout'));
        $this->assertGuest();

        $this->post($this->tenantUrl('login'), ['userid' => 'dev@dev.com', 'password' => '123456'])
            ->assertRedirect($this->tenantUrl('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_passwords_longer_than_12_characters_work(): void
    {
        // Bug B11: the login form used to refuse passwords longer than 12 characters.
        $user = $this->userWithPermissions(['dashboard'], ['password' => \Illuminate\Support\Facades\Hash::make('a-much-longer-passphrase')]);

        $this->post($this->tenantUrl('login'), ['userid' => $user->name, 'password' => 'a-much-longer-passphrase'])
            ->assertRedirect($this->tenantUrl('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->from($this->tenantUrl('login'))
            ->post($this->tenantUrl('login'), ['userid' => 'developer', 'password' => 'wrong-pass'])
            ->assertRedirect($this->tenantUrl('login'))
            ->assertSessionHasErrors('invalid');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = $this->userWithPermissions(['dashboard'], ['active' => 0]);

        $this->from($this->tenantUrl('login'))
            ->post($this->tenantUrl('login'), ['userid' => $user->name, 'password' => 'secret123'])
            ->assertSessionHasErrors('invalid');
        $this->assertGuest();
    }

    public function test_inactive_school_is_sent_to_inactive_page(): void
    {
        $this->tenant->update(['active' => 0]);

        $this->get($this->tenantUrl('login'))->assertRedirect($this->tenantUrl('inactive-tenant'));
    }

    public function test_central_domain_does_not_serve_tenant_pages(): void
    {
        $this->get('http://aligarh.test/')->assertOk()->assertSee('welcome Landlord');
    }
}
