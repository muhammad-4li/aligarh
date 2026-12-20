<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/**
 * Making invoices. Demo: Class 1 has Ali Tariq (1; last invoice 2 unpaid, net 3000, due 10 May 2025)
 * and Hamza Hussain (3; no invoices). Monthly tuition 3000, late fee 200. Today is 20 Oct 2025.
 */
class NewInvoiceApiTest extends TenantTestCase
{
    private function url(string $path): string
    {
        return $this->tenantUrl('spa-api/v1/' . $path);
    }

    private function db()
    {
        return DB::connection('tenant');
    }

    /** Ali gets a monthly transport fee and a one-time admission fee. */
    private function addFees(): void
    {
        $this->db()->table('additional_fees')->insert([
            ['student_id' => 1, 'fee_name' => 'Transport', 'amount' => 500, 'onetime' => 0, 'active' => 1],
            ['student_id' => 1, 'fee_name' => 'Admission', 'amount' => 1000, 'onetime' => 1, 'active' => 1],
        ]);
    }

    /** Invoices, lines and months as plain rows, without ids, times and who made them. */
    private function snapshot(): array
    {
        $invoices = $this->db()->table('invoice_master')->where('id', '>', 2)->orderBy('student_id')->get()
            ->map(fn ($row) => collect((array) $row)->only(['student_id', 'gr_no', 'total_amount', 'discount', 'net_amount', 'late_fee', 'paid_amount', 'date', 'due_date', 'payment_month'])->all());
        $lines = $this->db()->table('invoice_details')->join('invoice_master', 'invoice_master.id', '=', 'invoice_details.invoice_id')
            ->where('invoice_master.id', '>', 2)->orderBy('invoice_master.student_id')->orderBy('invoice_details.id')
            ->get(['invoice_master.student_id', 'fee_name', 'amount'])->map(fn ($row) => (array) $row)->all();
        $months = $this->db()->table('invoice_months')->where('invoice_id', '>', 2)->orderBy('student_id')->orderBy('month')->get(['student_id', 'month'])->map(fn ($row) => (array) $row)->all();
        $fees = $this->db()->table('additional_fees')->orderBy('id')->get(['fee_name', 'active'])->map(fn ($row) => (array) $row)->all();
        $students = $this->db()->table('students')->orderBy('id')->get(['id', 'total_amount', 'net_amount'])->map(fn ($row) => (array) $row)->all();

        return compact('invoices', 'lines', 'months', 'fees', 'students');
    }

    public function test_a_class_invoiced_here_matches_the_classic_screen(): void
    {
        $this->addFees();
        $request = ['months' => ['2025-11', '2025-12'], 'issue_date' => '2025-10-20', 'due_date' => '2025-10-30'];

        $this->db()->beginTransaction();
        $this->actingAs($this->developer())->post($this->tenantUrl('fee/bulk-create-invoice'), [
            'class_id' => 1, 'months' => ['2025-11-01', '2025-12-01'], 'issue_date' => '2025-10-20', 'due_date' => '2025-10-30',
        ])->assertRedirect();
        $classic = $this->snapshot();
        $this->db()->rollBack();

        $this->actingAs($this->developer())->postJson($this->url('invoices/bulk'), ['class_id' => 1, ...$request])
            ->assertOk()->assertJsonCount(2, 'data.made')->assertJsonCount(0, 'data.skipped');

        $this->assertNotEmpty($classic['invoices']);
        $this->assertEquals($classic, $this->snapshot());
        // Ali: 2 x 3000 tuition + 2 x 500 transport + 1000 admission + 3000 arrears.
        $this->assertSame(11000, (int) $this->db()->table('invoice_master')->where(['student_id' => 1])->orderByDesc('id')->value('net_amount'));
    }

    public function test_one_student_with_preview_and_checks(): void
    {
        $this->addFees();
        $user = $this->userWithPermissions(['fee.index', 'fee.create']);

        $this->actingAs($user)->getJson($this->url('students/1/new-invoice?months[]=2025-11'))
            ->assertOk()
            ->assertJsonPath('data.blocked', null)
            ->assertJsonPath('data.last_invoice.id', 2)
            ->assertJsonPath('data.amounts.tuition', '3000.00')
            ->assertJsonPath('data.amounts.others.1.name', 'Admission')
            ->assertJsonPath('data.amounts.arrears', '3000.00')
            ->assertJsonPath('data.amounts.net', '7500.00')
            ->assertJsonPath('data.months.0.month', '2025-04')
            ->assertJsonPath('data.months.0.invoice_id', 1);

        $this->actingAs($user)->postJson($this->url('students/1/invoices'), ['months' => ['2025-05'], 'issue_date' => '2025-10-20', 'due_date' => '2025-10-30'])
            ->assertStatus(422)->assertJsonValidationErrors('months');

        $id = $this->actingAs($user)->postJson($this->url('students/1/invoices'), ['months' => ['2025-11'], 'issue_date' => '2025-10-20', 'due_date' => '2025-10-30', 'discount' => 500])
            ->assertCreated()->assertJsonPath('data.net', '7000.00')->assertJsonPath('data.arrears', '3000.00')->json('data.id');
        $this->assertSame(0, (int) $this->db()->table('additional_fees')->where('fee_name', 'Admission')->value('active'));

        // The new invoice is not past its due date, so no other can be made yet.
        $this->actingAs($user)->getJson($this->url('students/1/new-invoice'))->assertJsonPath('data.blocked', "Invoice #{$id} is not past its due date yet.");
        $this->actingAs($user)->postJson($this->url('invoices/bulk'), ['class_id' => 1, 'months' => ['2025-12'], 'issue_date' => '2025-10-20', 'due_date' => '2025-10-30'])->assertForbidden();
    }

    public function test_a_guardian_s_children_with_skips(): void
    {
        $user = $this->userWithPermissions(['fee.bulk.create.group.invoice']);
        $this->actingAs($user)->postJson($this->url('invoices/bulk'), ['guardian_id' => 1, 'months' => ['2025-05'], 'issue_date' => '2025-10-20', 'due_date' => '2025-10-30'])
            ->assertOk()
            ->assertJsonCount(1, 'data.made')
            ->assertJsonPath('data.made.0.student.name', 'Sara Tariq')
            ->assertJsonPath('data.skipped.0.student.name', 'Ali Tariq');
        $this->actingAs($user)->postJson($this->url('invoices/bulk'), ['class_id' => 1, 'months' => ['2025-11'], 'issue_date' => '2025-10-20', 'due_date' => '2025-10-30'])->assertForbidden();
    }
}
