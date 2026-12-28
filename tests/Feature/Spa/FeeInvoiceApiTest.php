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

    /** @return list<int> the invoices listed, oldest first */
    private function listed(string $query): array
    {
        return collect($this->getJson($this->url("invoices?{$query}"))->assertOk()->json('data'))->pluck('id')->sort()->values()->all();
    }

    public function test_status_filter_matches_the_status_shown(): void
    {
        $this->actingAs($this->userWithPermissions(['fee.index']));
        $invoice = fn (array $values) => DB::connection('tenant')->table('invoice_master')->where('id', 2)->update($values);

        $this->assertSame([2], $this->listed('filter[status]=unpaid'));
        $this->assertSame([2], $this->listed('filter[status]=overdue'));

        // The net amount paid late still leaves the late fee of 200.
        $invoice(['paid_amount' => 3000, 'date_of_payment' => '2025-06-01', 'payment_type' => 'Chalan']);
        $this->assertSame([2], $this->listed('filter[status]=partly_paid'));
        $this->assertSame([1], $this->listed('filter[status]=paid'));
        $this->assertSame('partly_paid', $this->getJson($this->url('invoices/2'))->json('data.status'));

        // The same money on the due date pays it in full.
        $invoice(['date_of_payment' => '2025-05-10']);
        $this->assertSame([], $this->listed('filter[status]=partly_paid'));
        $this->assertSame([1, 2], $this->listed('filter[status]=paid'));
        $this->assertSame('paid', $this->getJson($this->url('invoices/2'))->json('data.status'));

        // Due today is not overdue yet.
        $invoice(['paid_amount' => 0, 'date_of_payment' => '0000-00-00', 'due_date' => '2025-10-20']);
        $this->assertSame([], $this->listed('filter[status]=overdue'));
    }

    public function test_more_filters(): void
    {
        $this->actingAs($this->userWithPermissions(['fee.index']));
        $tenant = DB::connection('tenant');
        $tenant->table('invoice_details')->insert(['invoice_id' => 2, 'fee_name' => 'Arrears', 'amount' => 500]);
        $tenant->table('invoice_master')->where('id', 2)->update(['net_amount' => 3500]);
        $section = $tenant->table('students')->where('id', 1)->value('section_id');

        $this->assertSame([1, 2], $this->listed("filter[section_id]={$section}"));
        $this->assertSame([], $this->listed('filter[section_id]=9999'));
        $this->assertSame([1], $this->listed('filter[month]=2025-04'));
        $this->assertSame([2], $this->listed('filter[month]=2025-05'));
        $this->assertSame([], $this->listed('filter[month]=2025-06'));
        $this->assertSame([2], $this->listed('filter[due_from]=2025-05-01&filter[due_to]=2025-05-10'));
        $this->assertSame([1], $this->listed('filter[paid_from]=2025-04-08&filter[paid_to]=2025-04-08'));
        $this->assertSame([], $this->listed('filter[paid_from]=2025-04-09'));
        // An invoice not paid has the payment day 0000-00-00, which is before every day.
        $this->assertSame([1], $this->listed('filter[paid_to]=2025-12-31'));
        $this->assertSame([2], $this->listed('filter[amount_from]=3001'));
        $this->assertSame([1], $this->listed('filter[amount_from]=3000&filter[amount_to]=3499'));
        $this->assertSame([2], $this->listed('filter[arrears]=1'));
        $this->assertSame([1], $this->listed('filter[arrears]=0'));

        $method = $tenant->table('invoice_master')->where('id', 1)->value('payment_type');
        $this->assertContains($method, ['Cash', 'Chalan']);
        $this->assertSame([1], $this->listed("filter[method]={$method}"));
        $this->assertSame([], $this->listed('filter[method]=' . ($method === 'Cash' ? 'Chalan' : 'Cash')));

        // A link that makes no sense shows the whole list.
        $this->assertSame([1, 2], $this->listed('filter[month]=2025-13&filter[amount_from]=abc&filter[status]=odd&filter[section_id][]=1&filter[due_from]=2025-02-31&filter[method]=Gold'));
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
