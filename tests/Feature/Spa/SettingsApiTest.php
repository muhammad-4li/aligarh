<?php

namespace Tests\Feature\Spa;

use App\Model\Landloard\Tenant;
use App\Model\StoredFile;
use App\Services\Files\FileStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TenantTestCase;

/** System settings through the new API, saved in the same shape as the classic screen saves them. */
class SettingsApiTest extends TenantTestCase
{
    private array $general = [
        'name' => 'Aligarh Grammar School', 'title' => 'Campus II', 'address' => '12 Main Road, Karachi',
        'contact_name' => 'Office', 'contact_no' => '02134567890', 'contact_email' => 'office@demo.test',
        'bank_name' => 'Meezan Bank', 'bank_address' => 'Gulshan Branch', 'bank_account_no' => 'PK00MEZN0001',
        'chalan_term_and_Condition' => 'Fees are not refundable.', 'show_chalan_terms' => true, 'show_bank_copy' => false,
        'show_chalan_barcode' => true, 'percentage_decimal_places' => 1,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->developer());
    }

    private function url(string $path): string
    {
        return $this->tenantUrl('spa-api/v1/' . $path);
    }

    private function info(): array
    {
        return Tenant::query()->findOrFail('demo')->system_info;
    }

    private function setInfo(array $info): void
    {
        // tenancy() keeps the tenant it already initialized, so change that instance.
        $tenant = tenancy()->tenant;
        $tenant->system_info = $info;
        $tenant->save();
    }

    public function test_general_settings_are_saved_as_the_classic_screen_saves_them(): void
    {
        $before = $this->info();
        $this->post($this->tenantUrl('system-setting/update'), ['email' => $this->general['contact_email']] + $this->general)->assertRedirect();
        $classic = $this->info()['general'];

        $this->setInfo($before);
        $this->putJson($this->url('settings/general'), $this->general)->assertOk()
            ->assertJsonPath('data.general.name', 'Aligarh Grammar School')->assertJsonPath('data.general.show_bank_copy', false);
        $this->assertEquals($classic, $this->info()['general']);

        $this->putJson($this->url('settings/general'), ['name' => ''] + $this->general)->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_date_and_time_formats_are_saved_and_reach_every_signed_in_user(): void
    {
        $this->getJson($this->url('me'))->assertOk()
            ->assertJsonPath('data.school.date_format', 'D MMM YYYY')->assertJsonPath('data.school.time_format', 'h:mm A');

        $this->putJson($this->url('settings/display'), ['date_format' => 'DD/MM/YYYY', 'time_format' => 'HH:mm'])->assertOk()
            ->assertJsonPath('data.display.date_format', 'DD/MM/YYYY')->assertJsonPath('data.display.time_format', 'HH:mm');
        $this->assertSame('DD/MM/YYYY', $this->info()['general']['date_format']);
        $this->assertArrayHasKey('name', $this->info()['general'], 'Saving the formats keeps the other school details.');
        $this->getJson($this->url('me'))->assertJsonPath('data.school.date_format', 'DD/MM/YYYY')->assertJsonPath('data.school.time_format', 'HH:mm');

        $this->putJson($this->url('settings/display'), ['date_format' => 'Y-m-d<script>', 'time_format' => 'HH:mm'])
            ->assertUnprocessable()->assertJsonValidationErrors('date_format');
    }

    public function test_secrets_are_never_sent_back_and_an_empty_one_keeps_what_is_saved(): void
    {
        $info = $this->info();
        $info['sms'] = ['provider' => 'lifetimesms', 'url' => 'https://sms.test/send', 'api_token' => 'TOKEN-123', 'api_secret' => 'SECRET-456', 'sender' => 'Aligarh'];
        $this->setInfo($info);

        $response = $this->getJson($this->url('settings'))->assertOk()
            ->assertJsonPath('data.integrations.sms.has_api_token', true)->assertJsonPath('data.integrations.smtp.has_password', false);
        $this->assertStringNotContainsString('TOKEN-123', $response->getContent());
        $this->assertStringNotContainsString('SECRET-456', $response->getContent());

        $this->putJson($this->url('settings/integrations'), ['sms' => ['provider' => 'lifetimesms', 'url' => 'https://sms.test/v2', 'api_token' => '', 'api_secret' => 'NEW-SECRET', 'sender' => 'School']])->assertOk();
        $sms = $this->info()['sms'];
        $this->assertSame(['TOKEN-123', 'NEW-SECRET', 'https://sms.test/v2', 'School'], [$sms['api_token'], $sms['api_secret'], $sms['url'], $sms['sender']]);

        $this->putJson($this->url('settings/integrations'), ['sms' => ['sender' => 'has space']])->assertUnprocessable()->assertJsonValidationErrors('sms.sender');
    }

    public function test_alerts_logo_and_modules(): void
    {
        $alerts = $this->getJson($this->url('settings'))->assertOk()->json('data.alerts');
        $this->assertSame('Messages', collect($alerts)->firstWhere('name', 'send_msg')['label']);
        $id = collect($alerts)->firstWhere('name', 'send_msg')['id'];
        $this->putJson($this->url('settings/notifications'), ['alerts' => [['id' => $id, 'mail' => false, 'sms' => true, 'whatsapp' => false]]])->assertOk();
        $this->assertSame(1, (int) DB::connection('tenant')->table('notifications_settings')->where('id', $id)->value('sms'));

        $this->post($this->url('settings/logo'), ['logo' => UploadedFile::fake()->image('logo.png', 1200, 400)->size(20)], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.general.logo_url', fn ($url) => str_contains((string) $url, 'system-setting/logo'));
        $file = StoredFile::query()->where('tenant_id', 'demo')->where('category', 'logo')->sole();
        $this->assertSame(FileStore::REF . $file->id, $this->info()['general']['logo']);
        Storage::disk('files')->assertExists($file->path);
        // Shrunk to fit 600 x 600 and kept as PNG.
        $this->assertSame([600, 200], array_slice(getimagesizefromstring(Storage::disk('files')->get($file->path)), 0, 2));
        $this->get($this->tenantUrl('system-setting/logo'))->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->post($this->url('settings/logo'), ['logo' => UploadedFile::fake()->create('logo.svg', 2, 'image/svg+xml')], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('logo');
        $this->deleteJson($this->url('settings/logo'))->assertOk()->assertJsonPath('data.general.logo_url', null);
        Storage::disk('files')->assertMissing($file->path);
        $this->assertNull(StoredFile::query()->find($file->id));

        // Switching a module off takes its permissions away from every role but Developer.
        $all = collect($this->getJson($this->url('settings/modules'))->assertOk()->json('data.groups'))->flatMap(fn ($group) => array_column($group['permissions'], 'name'));
        $this->putJson($this->url('settings/modules'), ['permissions' => $all->reject(fn ($name) => str_starts_with($name, 'library.'))->values()->all()])->assertOk();
        $admin = DB::connection('tenant')->table('role_has_permissions')->join('permissions', 'permissions.id', '=', 'permission_id')->where('role_id', 2);
        $this->assertSame(0, (clone $admin)->where('permissions.name', 'like', 'library.%')->count());
        $this->assertSame(0, $this->getJson($this->url('settings/modules'))->collect('data.allowed')->filter(fn ($name) => str_starts_with($name, 'library.'))->count());
        $this->putJson($this->url('settings/modules'), ['permissions' => ['made.up']])->assertUnprocessable();
    }

    public function test_modules_can_be_saved_when_the_saved_list_names_a_retired_permission(): void
    {
        $this->setInfo(['allowed_module_permissions' => ['students.index', 'smsnotifications.index']] + $this->info());

        $allowed = $this->getJson($this->url('settings/modules'))->assertOk()->assertJsonPath('data.allowed', ['students.index'])->json('data.allowed');
        $this->putJson($this->url('settings/modules'), ['permissions' => [...$allowed, 'student-reviews.make']])
            ->assertOk()->assertJsonPath('data.allowed', ['students.index', 'student-reviews.make']);
        $this->assertSame(['students.index', 'student-reviews.make'], $this->info()['allowed_module_permissions']);
    }

    public function test_each_part_needs_its_permission(): void
    {
        $this->actingAs($this->userWithPermissions(['system-setting.index']));
        $this->getJson($this->url('settings'))->assertOk();
        $this->putJson($this->url('settings/general'), $this->general)->assertForbidden();
        $this->getJson($this->url('settings/modules'))->assertForbidden();
    }
}
