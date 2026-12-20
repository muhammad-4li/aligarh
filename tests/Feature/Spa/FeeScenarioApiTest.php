<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/** The school's default fees (fee scenario) through the new API. */
class FeeScenarioApiTest extends TenantTestCase
{
    private array $fees = [
        'tuition_fee' => 4200,
        'late_fee' => 300,
        'additional_fees' => [
            ['name' => 'Admission Fee', 'amount' => 9000, 'one_time' => true, 'active' => true],
            ['name' => 'Sports', 'amount' => 250, 'one_time' => false, 'active' => false],
        ],
    ];

    private function url(string $path): string
    {
        return $this->tenantUrl('spa-api/v1/' . $path);
    }

    private function db()
    {
        return DB::connection('tenant');
    }

    /** Studying students' fees and their other fees, as plain rows. */
    private function snapshot(): array
    {
        $students = $this->db()->table('students')->whereNull('date_of_leaving')->orderBy('id')
            ->get(['id', 'tuition_fee', 'total_amount', 'net_amount', 'late_fee', 'discount'])->map(fn ($row) => (array) $row)->all();
        $others = $this->db()->table('additional_fees')->orderBy('student_id')->orderBy('fee_name')
            ->get(['student_id', 'fee_name', 'amount', 'onetime', 'active'])->map(fn ($row) => (array) $row)->all();

        return [$students, $others];
    }

    public function test_it_shows_the_defaults(): void
    {
        $this->actingAs($this->developer())->getJson($this->url('fees/scenario'))->assertOk()
            ->assertJsonPath('data.tuition_fee', (int) config('feeses.compulsory.tuition_fee'))
            ->assertJsonStructure(['data' => ['late_fee', 'total', 'studying', 'additional_fees' => [['name', 'amount', 'one_time', 'active']]]]);
    }

    public function test_saving_for_new_students_is_saved_as_the_classic_screen_saves_it(): void
    {
        $this->actingAs($this->developer())->putJson($this->url('fees/scenario'), ['apply_to' => 'new', ...$this->fees])->assertOk()
            ->assertJsonPath('data.tuition_fee', 4200)->assertJsonPath('data.total', 13200)->assertJsonMissingPath('students_updated');
        $new = json_decode($this->db()->table('tenant_settings')->where('key', 'feeses')->value('value'), true);

        $this->post($this->tenantUrl('fee-scenario/update'), [
            'type' => 1, 'tuition_fee' => 4200, 'late_fee' => 300,
            'fee' => [['fee_name' => 'Admission Fee', 'amount' => 9000, 'active' => 'on', 'onetime' => 'on'], ['fee_name' => 'Sports', 'amount' => 250]],
        ])->assertRedirect();
        $classic = json_decode($this->db()->table('tenant_settings')->where('key', 'feeses')->value('value'), true);

        $this->assertEquals($classic, $new);
        // The admission form starts with these fees.
        $this->getJson($this->url('students/admission-info'))->assertOk()
            ->assertJsonPath('data.default_fees.tuition_fee', 4200)
            ->assertJsonPath('data.default_fees.additional_fees.0', ['name' => 'Admission Fee', 'amount' => 9000, 'one_time' => true, 'active' => true]);
    }

    public function test_applying_to_all_students_gives_the_same_fees_as_the_classic_screen(): void
    {
        $this->db()->table('students')->where('id', 1)->update(['discount' => 500]);
        $settings = $this->db()->table('tenant_settings')->where('key', 'feeses')->value('value');

        $this->db()->beginTransaction();
        $this->actingAs($this->developer())->post($this->tenantUrl('fee-scenario/update'), [
            'type' => 2, 'tuition_fee' => 4200, 'late_fee' => 300, 'total_amount' => 13200,
            'fee' => [['fee_name' => 'Admission Fee', 'amount' => 9000, 'active' => 'on', 'onetime' => 'on'], ['fee_name' => 'Sports', 'amount' => 250]],
        ])->assertRedirect();
        $classic = $this->snapshot();
        $this->db()->rollBack();

        $studying = count($classic[0]);
        $this->putJson($this->url('fees/scenario'), ['apply_to' => 'all', ...$this->fees])->assertOk()->assertJsonPath('students_updated', $studying);
        $this->assertEquals($classic, $this->snapshot());
        $this->assertSame(12700, (int) $this->db()->table('students')->where('id', 1)->value('net_amount'));
        // The defaults for new students stay as they were.
        $this->assertSame($settings, $this->db()->table('tenant_settings')->where('key', 'feeses')->value('value'));
    }

    public function test_it_checks_the_fees_and_permissions(): void
    {
        $this->actingAs($this->developer())->putJson($this->url('fees/scenario'), [
            'apply_to' => 'some', 'tuition_fee' => -1, 'late_fee' => 0,
            'additional_fees' => [['name' => 'Sports', 'amount' => 1, 'one_time' => false, 'active' => true], ['name' => 'sports', 'amount' => 1, 'one_time' => false, 'active' => true]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['apply_to', 'tuition_fee', 'additional_fees.1.name']);

        $this->actingAs($this->userWithPermissions(['fee-scenario.index']));
        $this->getJson($this->url('fees/scenario'))->assertOk();
        $this->putJson($this->url('fees/scenario'), ['apply_to' => 'new', ...$this->fees])->assertForbidden();
    }
}
