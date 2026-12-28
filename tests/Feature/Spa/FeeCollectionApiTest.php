<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/**
 * The fee collection sheet. Demo: Ali Tariq (1, Class 1) has invoice 1 (paid) and 2 (net 3000, late fee
 * 200, due 10 May 2025, not paid). Today is 20 Oct 2025.
 */
class FeeCollectionApiTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->userWithPermissions(['fee.collect.store']));
    }

    private function invoice(int $student, array $values = []): int
    {
        return DB::table('invoice_master')->insertGetId($values + [
            'student_id' => $student, 'gr_no' => "GR-10{$student}", 'user_id' => 1, 'late_fee' => 100, 'total_amount' => 2000, 'discount' => 0, 'net_amount' => 2000,
            'paid_amount' => 0, 'payment_type' => '', 'date' => '2025-10-01', 'due_date' => '2025-10-31', 'date_of_payment' => '0000-00-00', 'created_at' => now(),
        ]);
    }

    private function sheet(string $query): array
    {
        return $this->getJson($this->tenantUrl("spa-api/v1/invoices/to-collect?{$query}"))->assertOk()->json('data');
    }

    private function collect(array $payments)
    {
        return $this->postJson($this->tenantUrl('spa-api/v1/invoices/payments'), ['payments' => $payments]);
    }

    public function test_a_class_shows_the_latest_unpaid_invoice_of_each_student(): void
    {
        $hamza = $this->invoice(3);
        $sheet = $this->sheet('class_id=1');
        $this->assertSame([2, $hamza], array_column($sheet['invoices'], 'id'));
        $this->assertSame('3000.00', $sheet['invoices'][0]['net']);
        $this->assertSame('Class 1', $sheet['invoices'][0]['student']['class']['name']);
        $this->assertSame([], $this->sheet('class_id=1&section_id=9999')['invoices']);

        // A newer invoice carries the balance of the older one, so only the newer is collected.
        $newer = $this->invoice(1, ['net_amount' => 5000]);
        $this->assertSame([$newer, $hamza], array_column($this->sheet('class_id=1')['invoices'], 'id'));

        $this->getJson($this->tenantUrl('spa-api/v1/invoices/to-collect'))->assertUnprocessable();
    }

    public function test_scanned_numbers_say_why_they_cannot_be_collected(): void
    {
        $sheet = $this->sheet('ids=2,1,999');
        $this->assertSame([2], array_column($sheet['invoices'], 'id'));
        $this->assertSame(['Invoice #1 is already paid.', 'There is no invoice #999.'], array_column($sheet['refused'], 'reason'));

        $newer = $this->invoice(1);
        $this->assertStringContainsString("Invoice #{$newer} is newer", $this->sheet('ids=2')['refused'][0]['reason']);
    }

    public function test_payments_are_recorded_together(): void
    {
        $hamza = $this->invoice(3);
        $this->collect([
            // After the due date, so with the late fee; the other is a part payment by bank.
            ['id' => 2, 'amount' => 3200, 'paid_on' => '2025-10-20', 'method' => 'Cash'],
            ['id' => $hamza, 'amount' => 500, 'paid_on' => '2025-10-18', 'method' => 'Chalan'],
        ])->assertOk()->assertJsonPath('data.count', 2)->assertJsonPath('data.total', '3700.00');

        $this->assertDatabaseHas('invoice_master', ['id' => 2, 'paid_amount' => 3200, 'date_of_payment' => '2025-10-20', 'payment_type' => 'Cash'], 'tenant');
        $this->assertDatabaseHas('invoice_master', ['id' => $hamza, 'paid_amount' => 500, 'date_of_payment' => '2025-10-18', 'payment_type' => 'Chalan'], 'tenant');
    }

    public function test_one_wrong_payment_stops_them_all(): void
    {
        $hamza = $this->invoice(3);
        $good = ['id' => $hamza, 'amount' => 2000, 'paid_on' => '2025-10-20', 'method' => 'Cash'];

        $this->collect([$good, ['id' => 2, 'amount' => 3300, 'paid_on' => '2025-10-20', 'method' => 'Cash']])
            ->assertUnprocessable()->assertJsonPath('errors.2|amount.0', 'The amount payable on that day is Rs 3,200.');
        $this->collect([$good, ['id' => 1, 'amount' => 10, 'paid_on' => '2025-10-20', 'method' => 'Cash']])
            ->assertUnprocessable()->assertJsonPath('errors.1|amount.0', 'Invoice #1 is already paid.');
        $this->collect([$good, ['id' => 2, 'amount' => 'x', 'paid_on' => '2025-10-21', 'method' => 'Gold']])
            ->assertUnprocessable()
            ->assertJsonPath('errors.2|amount.0', 'Enter the amount in whole rupees.')
            ->assertJsonPath('errors.2|paid_on.0', 'The payment date cannot be in the future.')
            ->assertJsonPath('errors.2|method.0', 'Choose cash or bank.');
        $this->collect([$good, $good])->assertUnprocessable();
        $this->assertDatabaseHas('invoice_master', ['id' => $hamza, 'paid_amount' => 0], 'tenant');
    }

    public function test_needs_the_collect_permission(): void
    {
        $this->actingAs($this->userWithPermissions(['fee.index']));
        $this->getJson($this->tenantUrl('spa-api/v1/invoices/to-collect?class_id=1'))->assertForbidden();
        $this->collect([])->assertForbidden();
    }
}
