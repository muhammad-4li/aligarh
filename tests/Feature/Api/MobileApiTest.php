<?php

namespace Tests\Feature\Api;

use App\Model\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
}
