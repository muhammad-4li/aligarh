<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/** Changing an invoice and a student's monthly fee. Demo: Ali Tariq (1), invoices 1 (April, paid) and 2 (May). */
class FeeEditApiTest extends TenantTestCase
{
    private function url(string $path): string
    {
        return $this->tenantUrl('spa-api/v1/' . $path);
    }

    public function test_changing_an_invoice(): void
    {
        $user = $this->userWithPermissions(['fee.index', 'fee.edit.invoice.post']);
        $edit = ['issue_date' => '2025-05-01', 'due_date' => '2025-05-15', 'months' => ['2025-05', '2025-06'], 'discount' => 500, 'late_fee' => 300,
            'lines' => [['name' => 'Tuition Fee', 'amount' => 6000], ['name' => 'Arrears', 'amount' => 0], ['name' => 'Books', 'amount' => 1200]]];

        $this->actingAs($user)->putJson($this->url('invoices/2'), $edit)
            ->assertOk()
            ->assertJsonPath('data.total', '7200.00')
            ->assertJsonPath('data.net', '6700.00')
            ->assertJsonPath('data.payable_after_due', '7000.00')
            ->assertJsonPath('data.months', ['2025-05', '2025-06'])
            ->assertJsonPath('data.lines.1.name', 'Books');

        $this->actingAs($user)->putJson($this->url('invoices/2'), [...$edit, 'months' => ['2025-04']])->assertStatus(422)->assertJsonValidationErrors('months');
        $this->actingAs($user)->putJson($this->url('invoices/2'), [...$edit, 'discount' => 9000])->assertStatus(422)->assertJsonValidationErrors('discount');
        $this->actingAs($this->userWithPermissions(['fee.index']))->putJson($this->url('invoices/2'), $edit)->assertForbidden();
    }

    public function test_changing_a_student_s_monthly_fee(): void
    {
        DB::connection('tenant')->table('additional_fees')->insert(['student_id' => 1, 'fee_name' => 'Transport', 'amount' => 500, 'onetime' => 0, 'active' => 1]);
        $transport = (int) DB::connection('tenant')->table('additional_fees')->where('fee_name', 'Transport')->value('id');
        $user = $this->userWithPermissions(['fee.update']);

        $this->actingAs($user)->getJson($this->url('students/1/fees'))->assertOk()->assertJsonPath('data.additional_fees.0.name', 'Transport');

        $this->actingAs($user)->putJson($this->url('students/1/fees'), [
            'tuition_fee' => 3500, 'late_fee' => 250, 'discount' => 300,
            'additional_fees' => [
                ['id' => $transport, 'name' => 'Transport', 'amount' => 600, 'one_time' => false, 'active' => true],
                ['name' => 'Admission', 'amount' => 2000, 'one_time' => true, 'active' => false],
            ],
        ])->assertOk()
            ->assertJsonPath('data.total', '4100.00')
            ->assertJsonPath('data.net', '3800.00')
            ->assertJsonPath('data.additional_fees.0.id', $transport)
            ->assertJsonPath('data.additional_fees.1.one_time', true);

        $this->actingAs($user)->putJson($this->url('students/1/fees'), ['tuition_fee' => 3500, 'late_fee' => 250, 'discount' => 0, 'additional_fees' => []])
            ->assertOk()->assertJsonCount(0, 'data.additional_fees');
        $this->assertSame(0, DB::connection('tenant')->table('additional_fees')->where('student_id', 1)->count());

        $other = (int) DB::connection('tenant')->table('additional_fees')->insertGetId(['student_id' => 2, 'fee_name' => 'Van', 'amount' => 1, 'onetime' => 0, 'active' => 1]);
        $this->actingAs($user)->putJson($this->url('students/1/fees'), ['tuition_fee' => 1, 'late_fee' => 0, 'discount' => 0, 'additional_fees' => [['id' => $other, 'name' => 'Van', 'amount' => 1, 'one_time' => false, 'active' => true]]])
            ->assertStatus(422)->assertJsonValidationErrors('additional_fees.0.id');
    }
}
