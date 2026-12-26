<?php

namespace Tests\Feature\Smoke;

use Illuminate\Support\Facades\RateLimiter;
use Tests\TenantTestCase;

/** The security pass of 26 Dec 2026: headers, sign-in limits, redirects after sign-in. */
class SecurityTest extends TenantTestCase
{
    public function test_every_answer_carries_the_browser_safety_headers(): void
    {
        foreach (['app/login', 'spa-api/v1/me'] as $path) {
            $this->get($this->tenantUrl($path))
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeaderMissing('X-Powered-By');
        }
    }

    public function test_the_classic_sign_in_never_sends_people_to_another_site(): void
    {
        foreach (['https://evil.example/login', '//evil.example', '/\\evil.example', 'javascript:alert(1)'] as $target) {
            $this->post($this->tenantUrl('login'), ['userid' => 'developer', 'password' => '123456', 'redirect' => $target])
                ->assertRedirect($this->tenantUrl('dashboard'));
            auth()->logout();
        }

        $this->post($this->tenantUrl('login'), ['userid' => 'developer', 'password' => '123456', 'redirect' => '/students?page=2'])
            ->assertRedirect($this->tenantUrl('students?page=2'));
    }

    public function test_the_classic_and_mobile_sign_ins_slow_down_password_guessing(): void
    {
        RateLimiter::clear('account:developer|127.0.0.1');
        for ($try = 1; $try <= 5; $try++) {
            $this->from($this->tenantUrl('login'))->post($this->tenantUrl('login'), ['userid' => 'developer', 'password' => "wrong-{$try}"])->assertRedirect();
        }
        $this->post($this->tenantUrl('login'), ['userid' => 'developer', 'password' => 'wrong-6'])->assertStatus(429);

        for ($try = 1; $try <= 5; $try++) {
            $this->postJson($this->tenantUrl('api/guardian/login'), ['user_id' => 'tariq.guardian', 'password' => "wrong-{$try}"]);
        }
        $this->postJson($this->tenantUrl('api/guardian/login'), ['user_id' => 'tariq.guardian', 'password' => 'wrong-6'])->assertStatus(429);
    }
}
