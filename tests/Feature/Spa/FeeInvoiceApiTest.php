<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/**
 * Fee invoices. Demo: Ali Tariq (student 1) has invoice 1 (April, paid 3000 on 8 Apr) and invoice 2
 * (May, net 3000, late fee 200, due 10 May 2025, not paid). Today is 20 Oct 2025.
 */
class FeeInvoiceApiTest extends TenantTestCase
{
    private function url(string $path): string
    {
        return $this->tenantUrl('spa-api/v1/' . $path);
    }

    public function test_list_and_one_invoice(): void
    {
        $user = $this->userWithPermissions(['fee.index']);

        $this->actingAs($user)->getJson($this->url('invoices'))
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', 2)
            ->assertJsonPath('data.0.status', 'overdue')
            ->assertJsonPath('data.0.months.0', '2025-05')
            ->assertJsonPath('data.0.student.class.name', 'Class 1')
            ->assertJsonPath('data.1.status', 'paid');

        $this->actingAs($user)->getJson($this->url('invoices?filter[status]=paid'))->assertJsonPath('meta.total', 1);
        $this->actingAs($user)->getJson($this->url('invoices?search=GR-101'))->assertJsonPath('meta.total', 2);
        $this->actingAs($user)->getJson($this->url('invoices?filter[class_id]=2'))->assertJsonPath('meta.total', 0);

        $this->actingAs($user)->getJson($this->url('invoices/2'))
            ->assertOk()
            ->assertJsonPath('data.net', '3000.00')
            ->assertJsonPath('data.payable_after_due', '3200.00')
            ->assertJsonPath('data.can_remove_payment', false);
    }

    public function test_recording_and_removing_a_payment(): void
    {
        $user = $this->userWithPermissions(['fee.index', 'fee.collect.store', 'fee.edit.invoice.post']);

        // Paid after the due date, so the late fee is due too.
        $this->actingAs($user)->postJson($this->url('invoices/2/payment'), ['paid_on' => '2025-10-20', 'amount' => 3300, 'method' => 'Cash'])
            ->assertStatus(422)->assertJsonValidationErrors('amount');
        $this->actingAs($user)->postJson($this->url('invoices/2/payment'), ['paid_on' => '2025-10-21', 'amount' => 3200, 'method' => 'Cash'])
            ->assertStatus(422)->assertJsonValidationErrors('paid_on');

        $this->actingAs($user)->postJson($this->url('invoices/2/payment'), ['paid_on' => '2025-10-20', 'amount' => 3200, 'method' => 'Chalan'])
            ->assertOk()->assertJsonPath('data.status', 'paid')->assertJsonPath('data.method', 'Chalan')->assertJsonPath('data.paid_on', '2025-10-20');
        $this->actingAs($user)->postJson($this->url('invoices/2/payment'), ['paid_on' => '2025-10-20', 'amount' => 1, 'method' => 'Cash'])
            ->assertStatus(422);

        $this->actingAs($user)->deleteJson($this->url('invoices/2/payment'))
            ->assertOk()->assertJsonPath('data.status', 'overdue')->assertJsonPath('data.paid', '0.00');
        // Invoice 1's balance is carried by invoice 2.
        $this->actingAs($user)->deleteJson($this->url('invoices/1/payment'))->assertStatus(422);

        // A part payment before the due date.
        DB::connection('tenant')->table('invoice_master')->where('id', 2)->update(['due_date' => '2025-10-25']);
        $this->actingAs($user)->postJson($this->url('invoices/2/payment'), ['paid_on' => '2025-10-20', 'amount' => 1000, 'method' => 'Cash'])
            ->assertOk()->assertJsonPath('data.status', 'partly_paid');
    }

    public function test_print_links_and_permissions(): void
    {
        $this->actingAs($this->developer())->get($this->tenantUrl('print/fees/chalan/2'))->assertOk()->assertSee('Ali Tariq');
        $this->actingAs($this->developer())->get($this->tenantUrl('print/fees/invoice/1'))->assertOk();
        $this->actingAs($this->userWithPermissions(['fee.index']))->postJson($this->url('invoices/2/payment'), [])->assertForbidden();
    }
}
