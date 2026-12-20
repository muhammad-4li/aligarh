<?php

namespace App\Services\Fees;

use App\Model\InvoiceDetail;
use App\Model\InvoiceMaster;
use App\Model\InvoiceMonth;
use App\Model\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Makes fee invoices the way the classic fee screen does (FeesController::CreateInvoice, CreateBulkInvoice
 * and CreateGroupInvoice), so an invoice made in the new UI is the same as one made there:
 *
 *  - arrears = the last invoice's net amount (plus its late fee if it was paid after the due date) - paid;
 *  - tuition = monthly tuition fee x months; each active other fee x months, or once if it is one-time;
 *  - discount = monthly discount x months; net = total - discount + arrears; total_amount stores total + arrears;
 *  - lines: "Tuition Fee", "Arrears", then each active other fee; a one-time fee is switched off once charged
 *    and taken off the student's monthly totals;
 *  - a student cannot get a new invoice while the last one is not past its due date, or for a month
 *    already invoiced.
 */
class InvoiceCreator
{
    /** Why the student cannot get an invoice for $months now, or null. */
    public function blocker(Student $student, array $months): ?string
    {
        $last = $this->lastInvoice($student);
        if ($last && $last->getRawOriginal('due_date') >= now()->toDateString()) {
            return "Invoice #{$last->id} is not past its due date yet.";
        }
        $taken = InvoiceMonth::query()->where('student_id', $student->id)->whereIn('month', $months)->pluck('month')
            ->map(fn ($month) => Carbon::parse($month)->format('M Y'));
        if ($taken->isNotEmpty()) {
            return 'Already invoiced: ' . $taken->implode(', ') . '.';
        }

        return null;
    }

    public function lastInvoice(Student $student): ?InvoiceMaster
    {
        return InvoiceMaster::query()->where('student_id', $student->id)->orderByDesc('id')->first();
    }

    public function arrears(Student $student): int
    {
        $last = $this->lastInvoice($student);
        if (! $last) {
            return 0;
        }
        $paidAfterDue = $last->getRawOriginal('date_of_payment') > $last->getRawOriginal('due_date');

        return ((int) $last->net_amount + ($paidAfterDue ? (int) $last->late_fee : 0)) - (int) $last->paid_amount;
    }

    /**
     * The invoice's amounts for $monthsCount months.
     *
     * @param  int|null  $tuition  total tuition to charge instead of monthly fee x months (the classic form let it be changed)
     * @param  int|null  $discount  total discount instead of monthly discount x months
     * @return array{tuition: int, others: list<array{name: string, amount: int, onetime: bool}>, total: int, discount: int, arrears: int, net: int, late_fee: int}
     */
    public function amounts(Student $student, int $monthsCount, ?int $tuition = null, ?int $discount = null): array
    {
        $tuition ??= (int) $student->tuition_fee * $monthsCount;
        $others = [];
        foreach ($student->AdditionalFee ?? [] as $fee) {
            if ($fee->active) {
                $others[] = ['name' => (string) $fee->fee_name, 'amount' => (int) ($fee->onetime ? $fee->amount : $fee->amount * $monthsCount), 'onetime' => (bool) $fee->onetime];
            }
        }
        $total = $tuition + array_sum(array_column($others, 'amount'));
        $discount ??= (int) $student->discount * $monthsCount;
        $arrears = $this->arrears($student);

        return [
            'tuition' => $tuition,
            'others' => $others,
            'total' => $total,
            'discount' => $discount,
            'arrears' => $arrears,
            'net' => $total - $discount + $arrears,
            'late_fee' => (int) $student->late_fee,
        ];
    }

    /** @param list<string> $months first days of months, Y-m-d */
    public function create(Student $student, array $months, string $issueDate, string $dueDate, int $userId, ?int $tuition = null, ?int $discount = null): InvoiceMaster
    {
        sort($months);

        return DB::transaction(function () use ($student, $months, $issueDate, $dueDate, $userId, $tuition, $discount) {
            $amounts = $this->amounts($student, count($months), $tuition, $discount);

            $invoice = new InvoiceMaster();
            $invoice->forceFill([
                'student_id' => $student->id,
                'gr_no' => $student->gr_no,
                'user_id' => $userId,
                'late_fee' => $amounts['late_fee'],
                'created_at' => Carbon::parse($issueDate)->startOfDay(),
                'date' => $issueDate,
                'due_date' => $dueDate,
                'total_amount' => $amounts['total'] + $amounts['arrears'],
                'discount' => $amounts['discount'],
                'net_amount' => $amounts['net'],
            ]);
            $invoice->save();

            InvoiceDetail::query()->create(['invoice_id' => $invoice->id, 'fee_name' => 'Tuition Fee', 'amount' => $amounts['tuition']]);
            InvoiceDetail::query()->create(['invoice_id' => $invoice->id, 'fee_name' => 'Arrears', 'amount' => $amounts['arrears']]);
            foreach ($student->AdditionalFee ?? [] as $fee) {
                if (! $fee->active) {
                    continue;
                }
                InvoiceDetail::query()->updateOrCreate(
                    ['invoice_id' => $invoice->id, 'fee_name' => $fee->fee_name],
                    ['amount' => $fee->onetime ? $fee->amount : $fee->amount * count($months)],
                );
                if ($fee->onetime) {
                    $fee->active = 0;
                    $fee->save();
                    $student->total_amount -= $fee->amount;
                    $student->net_amount -= $fee->amount;
                    $student->save();
                }
            }
            foreach ($months as $month) {
                InvoiceMonth::query()->updateOrCreate(['invoice_id' => $invoice->id, 'month' => $month], ['student_id' => $student->id]);
            }

            return $invoice;
        });
    }
}
