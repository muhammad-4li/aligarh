<?php

namespace Tests\Feature\Characterization;

use App\Model\InvoiceMaster;
use App\Model\Student;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MatchesTextSnapshots;
use Tests\TenantTestCase;

/**
 * Characterization tests: they record how fee invoices are calculated TODAY, so the
 * framework upgrade cannot change a school's money silently. Where today's behaviour
 * looks wrong, the test says so in a comment; it is fixed in its own part, never
 * as a side effect of an upgrade.
 */
class FeeInvoicesTest extends TenantTestCase
{
    use MatchesTextSnapshots;

    private function classOneStudents()
    {
        $classId = DB::table('classes')->where('name', 'Class 1')->value('id');

        return Student::where('class_id', $classId)->orderBy('id')->get();
    }

    private function bulkCreate(array $months, string $issue = '2025-10-20', string $due = '2025-10-30')
    {
        return $this->actingAs($this->developer())->post($this->tenantUrl('fee/bulk-create-invoice'), [
            'class_id' => DB::table('classes')->where('name', 'Class 1')->value('id'),
            'months' => $months,
            'issue_date' => $issue,
            'due_date' => $due,
        ]);
    }

    private function details(InvoiceMaster $invoice): array
    {
        return DB::table('invoice_details')->where('invoice_id', $invoice->id)
            ->orderBy('id')->pluck('amount', 'fee_name')->map(fn ($v) => (int) $v)->all();
    }

    public function test_bulk_invoice_adds_unpaid_previous_balance_as_arrears(): void
    {
        [$ali, $hamza] = $this->classOneStudents();

        $this->bulkCreate(['2025-10-01', '2025-11-01'])
            ->assertRedirect($this->tenantUrl('fee'))
            ->assertSessionHas('no_of_invoices', 2);

        // Ali: May invoice (3000) was never paid → 3000 arrears on top of 2 × 3000.
        $aliInvoice = InvoiceMaster::where('student_id', $ali->id)->latest('id')->first();
        $this->assertSame(0, (int) $aliInvoice->discount);
        $this->assertSame(9000, (int) $aliInvoice->net_amount);
        // Total = 2 × 3000 + 3000 arrears (B5: arrears used to be added twice → 12000).
        $this->assertSame(9000, (int) $aliInvoice->total_amount);
        $this->assertSame(200, (int) $aliInvoice->late_fee);
        $this->assertSame(['Tuition Fee' => 6000, 'Arrears' => 3000], $this->details($aliInvoice));
        $this->assertSame(
            ['2025-10-01', '2025-11-01'],
            DB::table('invoice_months')->where('invoice_id', $aliInvoice->id)->orderBy('month')->pluck('month')->all()
        );

        // Hamza: first invoice, no arrears.
        $hamzaInvoice = InvoiceMaster::where('student_id', $hamza->id)->latest('id')->first();
        $this->assertSame(6000, (int) $hamzaInvoice->net_amount);
        $this->assertSame(['Tuition Fee' => 6000, 'Arrears' => 0], $this->details($hamzaInvoice));
    }

    public function test_bulk_invoice_applies_discount_per_month(): void
    {
        [, $hamza] = $this->classOneStudents();
        $hamza->forceFill(['discount' => 500, 'net_amount' => 2500])->saveQuietly();

        $this->bulkCreate(['2025-10-01', '2025-11-01']);

        $invoice = InvoiceMaster::where('student_id', $hamza->id)->latest('id')->first();
        $this->assertSame(6000, (int) $invoice->total_amount);
        $this->assertSame(1000, (int) $invoice->discount);
        $this->assertSame(5000, (int) $invoice->net_amount);
    }

    public function test_bulk_invoice_adds_monthly_and_one_time_additional_fees(): void
    {
        [, $hamza] = $this->classOneStudents();
        // Student totals include their additional fees, as the student form saves them.
        $hamza->forceFill(['total_amount' => 4500, 'net_amount' => 4500])->saveQuietly();
        DB::table('additional_fees')->insert([
            ['student_id' => $hamza->id, 'fee_name' => 'Transport', 'amount' => 500, 'onetime' => 0, 'active' => 1],
            ['student_id' => $hamza->id, 'fee_name' => 'Admission', 'amount' => 1000, 'onetime' => 1, 'active' => 1],
        ]);

        $this->bulkCreate(['2025-10-01', '2025-11-01']);

        $invoice = InvoiceMaster::where('student_id', $hamza->id)->latest('id')->first();
        $this->assertSame(
            ['Tuition Fee' => 6000, 'Arrears' => 0, 'Transport' => 1000, 'Admission' => 1000],
            $this->details($invoice)
        );
        // Total matches the detail lines: one-time Admission once, Transport per month
        // (B6: the one-time fee used to be counted per month → 9000).
        $this->assertSame(8000, (int) $invoice->total_amount);
        $this->assertSame(8000, (int) $invoice->net_amount);

        // The one-time fee is switched off and removed from the student's monthly total.
        $this->assertSame(0, (int) DB::table('additional_fees')->where('fee_name', 'Admission')->value('active'));
        $this->assertSame(3500, (int) $hamza->fresh()->total_amount);
    }

    public function test_bulk_invoice_skips_students_already_invoiced_for_those_months(): void
    {
        $this->bulkCreate(['2025-10-01'])->assertSessionHas('no_of_invoices', 2);
        $this->bulkCreate(['2025-10-01'])->assertSessionHas('no_of_invoices', 0);
    }

    public function test_bulk_invoice_skips_students_whose_last_invoice_is_not_due_yet(): void
    {
        $this->bulkCreate(['2025-10-01'], '2025-10-20', '2025-10-30')->assertSessionHas('no_of_invoices', 2);
        // Different month, but the October invoices are still open (due 30 Oct > 20 Oct).
        $this->bulkCreate(['2025-11-01'])->assertSessionHas('no_of_invoices', 0);
    }

    public function test_late_payment_adds_late_fee_to_next_arrears(): void
    {
        [, $hamza] = $this->classOneStudents();
        $this->bulkCreate(['2025-09-01'], '2025-09-01', '2025-09-10');
        $september = InvoiceMaster::where('student_id', $hamza->id)->latest('id')->first();
        // Paid 3000 on 15 Sep, after the due date: the 200 late fee is still owed.
        DB::table('invoice_master')->where('id', $september->id)->update([
            'paid_amount' => 3000, 'date_of_payment' => '2025-09-15',
        ]);

        $this->bulkCreate(['2025-10-01']);

        $october = InvoiceMaster::where('student_id', $hamza->id)->latest('id')->first();
        $this->assertSame(['Tuition Fee' => 3000, 'Arrears' => 200], $this->details($october));
        $this->assertSame(3200, (int) $october->net_amount);
        $this->assertSame(3200, (int) $october->total_amount);
    }

    public function test_collecting_an_invoice_records_the_payment(): void
    {
        $invoice = InvoiceMaster::orderBy('id')->skip(1)->first(); // the unpaid May invoice

        $this->actingAs($this->developer())
            ->postJson($this->tenantUrl('fee/collect'), [
                'invoice_no' => $invoice->id,
                'date_of_payment' => '2025-10-20',
                'paid_amount' => 3200,
                'payment_type' => 'Cash',
            ], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJson(['type' => 'success']);

        $invoice->refresh();
        $this->assertSame(3200, (int) $invoice->paid_amount);
        $this->assertSame('2025-10-20', $invoice->getRawOriginal('date_of_payment'));
        $this->assertSame('Cash', $invoice->payment_type);
    }

    public function test_collecting_rejects_invalid_input(): void
    {
        $this->actingAs($this->developer())
            ->postJson($this->tenantUrl('fee/collect'), ['invoice_no' => 999999], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(422);
    }

    public function test_single_invoice_refuses_months_already_invoiced(): void
    {
        [$ali] = $this->classOneStudents();
        $before = InvoiceMaster::count();

        $this->actingAs($this->developer())
            ->from($this->tenantUrl('fee'))
            ->post($this->tenantUrl("fee/create/{$ali->id}"), [
                'months' => ['2025-05-01'],
                'issue_date' => '2025-10-20',
                'due_date' => '2025-10-30',
            ])
            ->assertRedirect($this->tenantUrl('fee'));

        $this->assertSame($before, InvoiceMaster::count());
    }

    public function test_single_invoice_works_out_the_totals_itself(): void
    {
        [$ali] = $this->classOneStudents();

        // Totals and arrears changed in the browser are ignored (B7); they used to be saved as sent.
        $this->actingAs($this->developer())->post($this->tenantUrl("fee/create/{$ali->id}"), [
            'months' => ['2025-10-01'],
            'issue_date' => '2025-10-20',
            'due_date' => '2025-10-30',
            'late_fee' => 200,
            'total_amount' => 1,
            'arrears' => 0,
            'discount' => 0,
            'net_amount' => 1,
            'total_tuition_fee' => 3000,
        ])->assertRedirect($this->tenantUrl('fee'));

        $invoice = InvoiceMaster::where('student_id', $ali->id)->latest('id')->first();
        $this->assertSame(6000, (int) $invoice->total_amount);
        $this->assertSame(6000, (int) $invoice->net_amount);
        $this->assertSame(['Tuition Fee' => 3000, 'Arrears' => 3000], $this->details($invoice));
    }

    public function test_single_invoice_keeps_what_the_form_lets_staff_change(): void
    {
        [, $hamza] = $this->classOneStudents();
        $hamza->forceFill(['discount' => 500])->saveQuietly();
        DB::table('additional_fees')->insert([
            ['student_id' => $hamza->id, 'fee_name' => 'Transport', 'amount' => 500, 'onetime' => 0, 'active' => 1],
            ['student_id' => $hamza->id, 'fee_name' => 'Admission', 'amount' => 1000, 'onetime' => 1, 'active' => 1],
        ]);
        $send = fn (array $input) => $this->actingAs($this->developer())->post($this->tenantUrl("fee/create/{$hamza->id}"), [
            'months' => ['2025-10-01', '2025-11-01'], 'issue_date' => '2025-10-20', 'due_date' => '2025-10-30', ...$input,
        ]);

        $before = InvoiceMaster::count();
        $send(['discount' => -5000])->assertSessionHasErrors('discount');
        $send(['months' => ['2025-10-01', '2025-10-01']])->assertSessionHasErrors('months.0');
        $this->assertSame($before, InvoiceMaster::count());

        $send(['total_tuition_fee' => 5000, 'discount' => 200, 'late_fee' => 50])->assertRedirect($this->tenantUrl('fee'));

        $invoice = InvoiceMaster::where('student_id', $hamza->id)->latest('id')->first();
        $this->assertSame(['Tuition Fee' => 5000, 'Arrears' => 0, 'Transport' => 1000, 'Admission' => 1000], $this->details($invoice));
        $this->assertSame([7000, 200, 6800, 50], [(int) $invoice->total_amount, (int) $invoice->discount, (int) $invoice->net_amount, (int) $invoice->late_fee]);
        $this->assertSame(0, (int) DB::table('additional_fees')->where('fee_name', 'Admission')->value('active'));
    }

    public function test_editing_an_invoice_adds_up_its_lines(): void
    {
        $invoice = InvoiceMaster::orderBy('id')->skip(1)->first(); // the unpaid May invoice
        $input = [
            'invoice_id' => $invoice->id, 'months' => ['2025-05-01'], 'issue_date' => '2025-05-01', 'due_date' => '2025-05-10',
            'total_amount' => 1, 'net_amount' => 1, 'discount' => 300, 'late_fee' => 100,
            'additionalfee' => [['fee_name' => 'Tuition Fee', 'amount' => 3000], ['fee_name' => 'Arrears', 'amount' => -200], ['fee_name' => 'Books', 'amount' => 700]],
        ];
        $post = fn (array $change = []) => $this->actingAs($this->developer())->post($this->tenantUrl('fee/edit-invoice'), [...$input, ...$change]);

        $post(['additionalfee' => null])->assertSessionHasErrors('additionalfee');
        $post(['additionalfee' => [['fee_name' => 'Books', 'amount' => 'many']]])->assertSessionHasErrors('additionalfee.0.amount');
        $post()->assertSessionHasNoErrors()->assertRedirect($this->tenantUrl('fee'));

        $invoice->refresh();
        $this->assertSame([3500, 300, 3200, 100], [(int) $invoice->total_amount, (int) $invoice->discount, (int) $invoice->net_amount, (int) $invoice->late_fee]);
        $this->assertSame(['Tuition Fee' => 3000, 'Arrears' => -200, 'Books' => 700], $this->details($invoice));
    }

    public function test_printed_invoice_and_challan_text_is_unchanged(): void
    {
        $this->bulkCreate(['2025-10-01', '2025-11-01']);
        [$ali] = $this->classOneStudents();
        $invoice = InvoiceMaster::where('student_id', $ali->id)->latest('id')->first();
        $this->actingAs($this->developer());

        $ids = ["Invoice #{$invoice->id}" => 'Invoice #{invoice_id}', "Bill No. {$invoice->id}" => 'Bill No. {invoice_id}'];

        $this->assertMatchesRenderedSnapshot('fee-invoice-print',
            $this->get($this->tenantUrl("fee/invoice/{$invoice->id}"))->assertOk()->getContent(), $ids);
        $this->assertMatchesRenderedSnapshot('fee-challan-print',
            $this->get($this->tenantUrl("fee/chalan/{$invoice->id}"))->assertOk()->getContent(), $ids);
    }
}
