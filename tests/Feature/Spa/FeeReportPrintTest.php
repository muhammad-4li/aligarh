<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/**
 * Fee collection reports opened from the new UI must read exactly like the classic ones.
 * Demo: invoice 1 (April, paid) and invoice 2 (May, unpaid); the session runs April 2025 to March 2026.
 */
class FeeReportPrintTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->developer());
    }

    /** The page without the form token, which differs between requests. */
    private function page(string $html): string
    {
        return preg_replace('/name="_token" value="[^"]*"|<meta name="csrf-token" content="[^"]*"/', '', $html);
    }

    private function assertSameAsClassic(string $classicPath, array $form, string $newPath): void
    {
        $classic = $this->post($this->tenantUrl($classicPath), $form)->assertOk()->getContent();
        $new = $this->get($this->tenantUrl($newPath))->assertOk()->getContent();
        $this->assertSame($this->page($classic), $this->page($new));
    }

    public function test_reports_read_like_the_classic_ones(): void
    {
        $this->assertSameAsClassic('fee-collection-reports/fee-receipts-statment', ['start' => '2025-04-01', 'end' => '2025-06-01'], 'print/fees/reports/receipts?start=2025-04&end=2025-06');
        $this->assertSameAsClassic('fee-collection-reports/fee-receipts-statment', ['start' => '2025-04-01', 'end' => '2025-06-01', 'student_id' => 1], 'print/fees/reports/receipts?start=2025-04&end=2025-06&student_id=1');
        $this->assertSameAsClassic('fee-collection-reports/daily-fee-collection', ['start' => '2025-04-01', 'end' => '2025-10-20'], 'print/fees/reports/daily?start=2025-04-01&end=2025-10-20');
        $this->assertSameAsClassic('fee-collection-reports/freeship-students', [], 'print/fees/reports/freeship');
        $this->assertSameAsClassic('fee-collection-reports/unpaid-fee-statment', ['class' => 1, 'month' => '2025-10-01'], 'print/fees/reports/unpaid?class=1&month=2025-10');
        $this->assertSameAsClassic('fee-collection-reports/yearly-collection-statment', ['class' => 1], 'print/fees/reports/yearly?class=1');
    }

    public function test_invoice_prints_read_like_the_classic_ones(): void
    {
        // An unpaid invoice has no payment date, as the fee screens save it (the demo data fills one in).
        DB::connection('tenant')->table('invoice_master')->where('paid_amount', 0)->update(['date_of_payment' => '0000-00-00']);
        $classic = $this->get($this->tenantUrl('fee/bulk-print-invoice?class_id=1&paid=0'))->assertOk()->getContent();
        $this->assertSame($this->page($classic), $this->page($this->get($this->tenantUrl('print/fees/invoices?class_id=1&status=unpaid'))->assertOk()->getContent()));
        $classic = $this->get($this->tenantUrl('fee/bulk-print-invoice?ids[]=1&ids[]=2'))->assertOk()->getContent();
        $this->assertSame($this->page($classic), $this->page($this->get($this->tenantUrl('print/fees/invoices?ids[]=1&ids[]=2'))->assertOk()->getContent()));

        $guardian = (int) DB::connection('tenant')->table('students')->where('id', 1)->value('guardian_id');
        $classic = $this->get($this->tenantUrl("fee/group-chalan/{$guardian}"))->assertOk()->getContent();
        $this->assertSame($this->page($classic), $this->page($this->get($this->tenantUrl("print/fees/family-chalan/{$guardian}"))->assertOk()->getContent()));
    }

    public function test_nothing_to_print_shows_a_plain_page(): void
    {
        $this->get($this->tenantUrl('print/fees/invoices?class_id=2&status=paid'))->assertStatus(422)->assertSee('No invoices match.');
        // The other filters of the invoice list narrow the print too.
        $may = $this->page($this->get($this->tenantUrl('print/fees/invoices?class_id=1&month=2025-05'))->assertOk()->getContent());
        $this->assertSame($this->page($this->get($this->tenantUrl('print/fees/invoices?ids[]=2'))->assertOk()->getContent()), $may);
        $this->get($this->tenantUrl('print/fees/invoices?class_id=1&status=partly_paid'))->assertStatus(422)->assertSee('No invoices match.');
        $this->get($this->tenantUrl('print/fees/invoices?' . http_build_query(['ids' => range(1, 51)])))->assertStatus(422);
        DB::connection('tenant')->table('invoice_master')->update(['paid_amount' => 1, 'date_of_payment' => '2025-10-01']);
        $guardian = (int) DB::connection('tenant')->table('students')->where('id', 1)->value('guardian_id');
        $this->get($this->tenantUrl("print/fees/family-chalan/{$guardian}"))->assertStatus(422)->assertSee('None of this family');
    }

    public function test_reports_show_real_figures(): void
    {
        $receipts = $this->get($this->tenantUrl('print/fees/reports/receipts?start=2025-04&end=2025-06'))->assertOk();
        $receipts->assertSee(DB::connection('tenant')->table('students')->where('id', 1)->value('name'));
        $this->get($this->tenantUrl('print/fees/reports/unpaid?class=1&month=2025-10'))->assertOk()->assertSee('Oct-2025');
    }

    public function test_a_bad_link_shows_a_plain_page(): void
    {
        $this->get($this->tenantUrl('print/fees/reports/receipts?start=2025-06&end=2025-04'))->assertStatus(422)->assertSee('The last month is before the first month.');
        $this->get($this->tenantUrl('print/fees/reports/unpaid?class=1&month=2027-01'))->assertStatus(422)->assertSee('Choose a month inside the session');
        $this->get($this->tenantUrl('print/fees/reports/daily?start=nope'))->assertStatus(422)->assertSee('Something is missing from the link');
    }

    public function test_each_report_needs_its_own_permission(): void
    {
        $this->actingAs($this->userWithPermissions(['fee-collection-reports.index', 'fee-collection-reports.free.ship.students']));
        $this->get($this->tenantUrl('print/fees/reports/freeship'))->assertOk();
        $this->get($this->tenantUrl('print/fees/reports/yearly?class=1'))->assertForbidden();
    }
}
