<?php

namespace Tests\Feature\Api;

use App\Model\Landloard\Tenant;
use Tests\TenantTestCase;

/**
 * Invoice Ninja webhook on the central domain that creates and updates schools.
 */
class LandlordWebhookTest extends TenantTestCase
{
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'id' => 'ninja-42',
            'name' => 'Green Valley School',
            'phone' => '0211234567',
            'address1' => 'Block 5, ',
            'address2' => 'Clifton',
            'website' => 'https://greenvalley.aligarh.test',
            'archived_at' => 0,
            'custom_value1' => 'Aligarh',
            'custom_value2' => 'greenvalley',
            'custom_value3' => json_encode(['systemInfo' => ['general' => ['student_capacity' => 750]]]),
        ], $overrides);
    }

    public function test_webhook_without_the_secret_is_refused(): void
    {
        config(['services.landlord_webhook.secret' => 'top-secret']);

        $this->postJson('http://aligarh.test/api/client/create', $this->payload())->assertStatus(401);
        $this->postJson('http://aligarh.test/api/client/create', $this->payload(), ['X-Aligarh-Webhook-Secret' => 'wrong'])
            ->assertStatus(401);
        $this->assertNull(Tenant::find('greenvalley'));
    }

    public function test_webhook_is_closed_when_no_secret_is_configured(): void
    {
        config(['services.landlord_webhook.secret' => null]);

        $this->postJson('http://aligarh.test/api/client/create', $this->payload(), ['X-Aligarh-Webhook-Secret' => ''])
            ->assertStatus(401);
    }

    public function test_webhook_creates_a_school_with_its_settings(): void
    {
        config(['services.landlord_webhook.secret' => 'top-secret']);

        $this->postJson('http://aligarh.test/api/client/create', $this->payload(), ['X-Aligarh-Webhook-Secret' => 'top-secret'])
            ->assertCreated();

        $tenant = Tenant::findOrFail('greenvalley');
        $this->assertSame('Green Valley School', $tenant->name);
        $this->assertSame('greenvalley.aligarh.test', $tenant->domains()->value('domain'));
        // Saved under the key the app reads, with defaults filled in.
        $this->assertSame(750, $tenant->system_info['general']['student_capacity']);
        $this->assertArrayHasKey('smtp', $tenant->system_info);
    }

    public function test_webhook_update_keeps_settings_saved_in_the_app(): void
    {
        config(['services.landlord_webhook.secret' => 'top-secret']);
        $headers = ['X-Aligarh-Webhook-Secret' => 'top-secret'];
        $this->postJson('http://aligarh.test/api/client/create', $this->payload(), $headers)->assertCreated();

        // The school changes a setting in System Settings.
        $tenant = Tenant::findOrFail('greenvalley');
        $info = $tenant->system_info;
        $info['general']['title'] = 'GVS Karachi';
        $tenant->system_info = $info;
        $tenant->save();

        $this->postJson('http://aligarh.test/api/client/update', $this->payload(['name' => 'Green Valley School (Clifton)']), $headers)
            ->assertOk();

        $tenant = Tenant::findOrFail('greenvalley');
        $this->assertSame('Green Valley School (Clifton)', $tenant->name);
        $this->assertSame('GVS Karachi', $tenant->system_info['general']['title']);
        $this->assertSame(750, $tenant->system_info['general']['student_capacity']);
    }

    public function test_migration_moves_settings_saved_under_the_old_key(): void
    {
        \Illuminate\Support\Facades\DB::connection('mysql_landlord')->table('tenants')->insert([
            'id' => 'legacy', 'name' => 'Legacy School', 'active' => 1, 'contact_name' => 'x', 'contact_number' => '1',
            'data' => json_encode([
                'systemInfo' => ['general' => ['title' => 'From webhook', 'student_capacity' => 300]],
                'system_info' => ['general' => ['title' => 'Saved in app']],
            ]),
        ]);

        (require base_path('database/migrations/2026_12_20_100000_move_tenant_system_info_key.php'))->up();

        $data = json_decode(\Illuminate\Support\Facades\DB::connection('mysql_landlord')->table('tenants')->where('id', 'legacy')->value('data'), true);
        $this->assertArrayNotHasKey('systemInfo', $data);
        $this->assertSame(['title' => 'Saved in app', 'student_capacity' => 300], $data['system_info']['general']);
    }
}
