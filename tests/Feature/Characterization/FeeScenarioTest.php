<?php

namespace Tests\Feature\Characterization;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/**
 * The fee scenario (default fees for new students) is saved per school.
 */
class FeeScenarioTest extends TenantTestCase
{
    public function test_school_starts_with_the_server_defaults(): void
    {
        $this->assertSame(
            config('feeses.compulsory.tuition_fee'),
            json_decode(DB::table('tenant_settings')->where('key', 'feeses')->value('value'), true)['compulsory']['tuition_fee']
        );
    }

    public function test_saving_the_scenario_changes_this_school_only(): void
    {
        $file = file_get_contents(config_path('feeses.php'));

        $this->actingAs($this->developer())
            ->post($this->tenantUrl('fee-scenario/update'), [
                'type' => 1,
                'tuition_fee' => 4200,
                'late_fee' => 300,
                'fee' => [
                    ['fee_name' => 'Admission Fee', 'amount' => 9000, 'active' => 'on', 'onetime' => 'on'],
                    ['fee_name' => 'Sports', 'amount' => 250],
                ],
            ])
            ->assertRedirect($this->tenantUrl('fee-scenario'));

        $saved = json_decode(DB::table('tenant_settings')->where('key', 'feeses')->value('value'), true);
        // MySQL's JSON type reorders object keys (MariaDB keeps them), so compare without key order.
        $this->assertEquals(['tuition_fee' => 4200, 'late_fee' => 300], $saved['compulsory']);
        $this->assertSame(
            [['fee_name' => 'Admission Fee', 'amount' => 9000, 'active' => 1, 'onetime' => 1],
             ['fee_name' => 'Sports', 'amount' => 250, 'active' => 0, 'onetime' => 0]],
            json_decode($saved['additional_fee'], true)
        );

        // The shared config file on the server is no longer rewritten.
        $this->assertSame($file, file_get_contents(config_path('feeses.php')));

        // The next page load uses the school's values (applied when the school is loaded).
        config(['feeses' => require config_path('feeses.php')]);
        app(\App\Support\TenantSettings::class)->apply();
        $this->assertSame(4200, config('feeses.compulsory.tuition_fee'));
        $this->get($this->tenantUrl('fee-scenario'))->assertOk()->assertSee('tuition_fee: 4200', false);
    }
}
