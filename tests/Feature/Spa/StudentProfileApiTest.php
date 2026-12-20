<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/** Student profile, leaving the school and fee invoices (demo school, today 2025-10-20). */
class StudentProfileApiTest extends TenantTestCase
{
    private function as(array $permissions)
    {
        return $this->actingAs($this->userWithPermissions($permissions));
    }

    public function test_profile_shows_details_guardian_and_siblings(): void
    {
        $this->as(['students.profile'])->getJson($this->tenantUrl('spa-api/v1/students/1'))
            ->assertOk()
            ->assertJsonPath('data.name', 'Ali Tariq')
            ->assertJsonPath('data.class.name', 'Class 1')
            ->assertJsonPath('data.date_of_birth', fn ($date) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date) === 1)
            ->assertJsonPath('data.guardian.siblings.0.name', 'Sara Tariq')
            ->assertJsonPath('data.guardian.siblings.0.class', 'Class 2')
            ->assertJsonCount(1, 'data.guardian.siblings')
            ->assertJsonMissingPath('data.fees');
    }

    public function test_fee_details_only_for_users_who_see_fees(): void
    {
        $this->as(['students.profile', 'fee.index'])->getJson($this->tenantUrl('spa-api/v1/students/1'))
            ->assertJsonPath('data.fees.monthly_fee', fn ($amount) => preg_match('/^\d+\.\d{2}$/', $amount) === 1);
    }

    public function test_profile_needs_its_permission(): void
    {
        $this->as(['students.index'])->getJson($this->tenantUrl('spa-api/v1/students/1'))->assertForbidden();
        $this->as(['students.profile'])->getJson($this->tenantUrl('spa-api/v1/students/999'))->assertNotFound();
    }

    public function test_recording_that_a_student_left(): void
    {
        $this->as(['students.profile', 'students.leave'])
            ->postJson($this->tenantUrl('spa-api/v1/students/2/leave'), ['date_of_leaving' => '2025-10-15', 'cause_of_leaving' => 'Moved to Lahore'])
            ->assertOk()
            ->assertJsonPath('data.active', false)
            ->assertJsonPath('data.date_of_leaving', '2025-10-15');

        $this->assertDatabaseHas('students', ['id' => 2, 'active' => 0, 'cause_of_leaving' => 'Moved to Lahore'], 'tenant');

        // Leaving twice is refused.
        $this->as(['students.profile', 'students.leave'])
            ->postJson($this->tenantUrl('spa-api/v1/students/2/leave'), ['date_of_leaving' => '2025-10-16'])
            ->assertStatus(422)->assertJsonValidationErrors('date_of_leaving');
    }

    public function test_leaving_date_must_make_sense(): void
    {
        $admitted = DB::table('students')->where('id', 3)->value('date_of_admission');

        $this->as(['students.leave'])
            ->postJson($this->tenantUrl('spa-api/v1/students/3/leave'), ['date_of_leaving' => '2025-12-01'])
            ->assertStatus(422)->assertJsonValidationErrors('date_of_leaving');

        $before = date('Y-m-d', strtotime($admitted . ' -1 day'));
        $this->as(['students.leave'])
            ->postJson($this->tenantUrl('spa-api/v1/students/3/leave'), ['date_of_leaving' => $before])
            ->assertStatus(422)->assertJsonValidationErrors('date_of_leaving');

        $this->as(['students.leave'])->postJson($this->tenantUrl('spa-api/v1/students/3/leave'), [])
            ->assertStatus(422)->assertJsonValidationErrors('date_of_leaving');
    }

    public function test_leaving_needs_its_permission(): void
    {
        $this->as(['students.profile'])
            ->postJson($this->tenantUrl('spa-api/v1/students/2/leave'), ['date_of_leaving' => '2025-10-15'])
            ->assertForbidden();
    }

    public function test_invoices_newest_first_with_balance_and_status(): void
    {
        $this->as(['fee.index'])->getJson($this->tenantUrl('spa-api/v1/students/1/invoices'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.month', '2025-05')
            ->assertJsonPath('data.0.status', 'unpaid')
            ->assertJsonPath('data.0.balance', '3000.00')
            ->assertJsonPath('data.0.paid_on', null)
            ->assertJsonPath('data.1.status', 'paid')
            ->assertJsonPath('data.1.paid_on', '2025-04-08');

        $this->as(['students.profile'])->getJson($this->tenantUrl('spa-api/v1/students/1/invoices'))->assertForbidden();
    }

    public function test_id_card_details(): void
    {
        $this->as(['students.card'])->getJson($this->tenantUrl('spa-api/v1/students/1/id-card'))
            ->assertOk()
            ->assertJsonPath('data.student.name', 'Ali Tariq')
            ->assertJsonPath('data.student.class', 'Class 1')
            ->assertJsonStructure(['data' => ['student' => ['gr_no', 'session', 'phone', 'issued_on'], 'school' => ['name', 'address', 'phone', 'logo_url']]]);

        $this->as(['students.profile'])->getJson($this->tenantUrl('spa-api/v1/students/1/id-card'))->assertForbidden();
    }
}
