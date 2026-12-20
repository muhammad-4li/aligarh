<?php

namespace Tests\Feature\Commands;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

class CheckInvoiceTotalsTest extends TenantTestCase
{
    private function invoice(int $total, int $net, array $lines, int $paid = 0, int $discount = 0): int
    {
        $student = DB::table('students')->orderBy('id')->first();
        $id = DB::table('invoice_master')->insertGetId([
            'user_id' => 1, 'student_id' => $student->id, 'gr_no' => $student->gr_no,
            'payment_month' => '2025-09-01', 'discount' => $discount, 'paid_amount' => $paid,
            'payment_type' => 'Cash', 'total_amount' => $total, 'net_amount' => $net, 'late_fee' => 200,
            'due_date' => '2025-09-10', 'date' => '2025-09-01', 'date_of_payment' => '2025-09-05',
            'created_by' => 1,
        ]);
        foreach ($lines as $name => $amount) {
            DB::table('invoice_details')->insert(['invoice_id' => $id, 'fee_name' => $name, 'amount' => $amount]);
        }

        return $id;
    }

    private function totals(int $id): array
    {
        $row = DB::table('invoice_master')->find($id);

        return [(int) $row->total_amount, (int) $row->net_amount];
    }

    public function test_report_lists_wrong_invoices_and_changes_nothing(): void
    {
        $arrearsTwice = $this->invoice(12000, 9000, ['Tuition Fee' => 6000, 'Arrears' => 3000]);
        $correct = $this->invoice(3000, 2500, ['Tuition Fee' => 3000], 0, 500);

        $this->artisan('fees:check-invoice-totals', ['--tenants' => [self::TENANT_ID]])
            ->expectsOutputToContain('1 invoice(s) with a wrong total')
            ->expectsOutputToContain('Nothing was changed')
            ->assertExitCode(0);

        $this->assertSame([12000, 9000], $this->totals($arrearsTwice));
        $this->assertSame([3000, 2500], $this->totals($correct));
    }

    public function test_fix_repairs_unpaid_invoices_and_skips_paid_ones(): void
    {
        $arrearsTwice = $this->invoice(12000, 9000, ['Tuition Fee' => 6000, 'Arrears' => 3000]);
        $oneTimeFeeTwice = $this->invoice(9000, 9000, ['Tuition Fee' => 6000, 'Arrears' => 0, 'Transport' => 1000, 'Admission' => 1000]);
        $paid = $this->invoice(9000, 9000, ['Tuition Fee' => 6000, 'Admission' => 1000, 'Transport' => 1000], 9000);

        $this->artisan('fees:check-invoice-totals', ['--tenants' => [self::TENANT_ID], '--fix' => true])
            ->expectsOutputToContain('Wrong invoices: 3. Fixed: 2. Skipped because paid: 1.')
            ->assertExitCode(0);

        $this->assertSame([9000, 9000], $this->totals($arrearsTwice));
        $this->assertSame([8000, 8000], $this->totals($oneTimeFeeTwice));
        $this->assertSame([9000, 9000], $this->totals($paid));
    }

    public function test_include_paid_repairs_paid_invoices_too(): void
    {
        $paid = $this->invoice(9000, 9000, ['Tuition Fee' => 6000, 'Admission' => 1000, 'Transport' => 1000], 9000);

        $this->artisan('fees:check-invoice-totals', [
            '--tenants' => [self::TENANT_ID], '--fix' => true, '--include-paid' => true,
        ])->assertExitCode(0);

        $this->assertSame([8000, 8000], $this->totals($paid));
    }

    public function test_demo_school_invoices_are_all_correct(): void
    {
        $this->artisan('fees:check-invoice-totals', ['--tenants' => [self::TENANT_ID]])
            ->expectsOutputToContain('0 invoice(s) with a wrong total')
            ->assertExitCode(0);
    }
}
