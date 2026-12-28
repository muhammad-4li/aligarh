<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/** Guardians (demo school: guardian 1 has Ali and Sara Tariq, guardian 2 has Hamza and Zainab Hussain). */
class GuardianApiTest extends TenantTestCase
{
    private function as(array $permissions)
    {
        return $this->actingAs($this->userWithPermissions($permissions));
    }

    public function test_list_with_search_and_children_counts(): void
    {
        DB::table('students')->where('id', 2)->update(['active' => 0]);

        $this->as(['guardian.index'])->getJson($this->tenantUrl('spa-api/v1/guardians?sort=name'))
            ->assertOk()
            ->assertJsonPath('meta.total', DB::table('guardians')->count())
            ->assertJsonStructure(['data' => [['id', 'name', 'phone', 'children_studying', 'children']]]);

        $first = DB::table('guardians')->where('id', 1)->value('name');
        $this->as(['guardian.index'])->getJson($this->tenantUrl('spa-api/v1/guardians?search=' . urlencode($first)))
            ->assertOk()
            ->assertJsonPath('data.0.id', 1)
            ->assertJsonPath('data.0.children', 2)
            ->assertJsonPath('data.0.children_studying', 1)
            ->assertJsonCount(1, 'data.0.studying')
            ->assertJsonStructure(['data' => [['studying' => [['id', 'name', 'class', 'photo_url']]]]]);

        $this->as(['students.index'])->getJson($this->tenantUrl('spa-api/v1/guardians'))->assertForbidden();
    }

    public function test_profile_lists_children_and_fees_for_fee_users(): void
    {
        $this->as(['guardian.profile'])->getJson($this->tenantUrl('spa-api/v1/guardians/1'))
            ->assertOk()
            ->assertJsonCount(2, 'data.children')
            ->assertJsonPath('data.children.0.class.name', fn ($name) => str_starts_with($name, 'Class'))
            ->assertJsonMissingPath('data.monthly_fee_total')
            ->assertJsonMissingPath('data.children.0.monthly_fee');

        $this->as(['guardian.profile', 'fee.index'])->getJson($this->tenantUrl('spa-api/v1/guardians/1'))
            ->assertJsonPath('data.monthly_fee_total', fn ($amount) => preg_match('/^\d+\.\d{2}$/', $amount) === 1);
    }

    public function test_invoices_of_all_children(): void
    {
        $this->as(['fee.index'])->getJson($this->tenantUrl('spa-api/v1/guardians/1/invoices'))
            ->assertOk()
            ->assertJsonPath('data.0.student.name', fn ($name) => in_array($name, ['Ali Tariq', 'Sara Tariq'], true));
    }

    public function test_editing_a_guardian(): void
    {
        $this->as(['guardian.profile'])->putJson($this->tenantUrl('spa-api/v1/guardians/2'), ['name' => 'Changed'])->assertForbidden();

        $this->as(['guardian.profile', 'guardian.edit'])
            ->putJson($this->tenantUrl('spa-api/v1/guardians/2'), ['name' => 'Hussain Ahmed', 'phone' => '03331234567', 'income' => 85000])
            ->assertOk()
            ->assertJsonPath('data.name', 'Hussain Ahmed')
            ->assertJsonPath('data.income', '85000.00');

        $this->as(['guardian.edit'])->putJson($this->tenantUrl('spa-api/v1/guardians/2'), ['name' => ''])
            ->assertStatus(422)->assertJsonValidationErrors('name');
    }
}
