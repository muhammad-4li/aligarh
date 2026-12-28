<?php

namespace App\Services\Fees;

use App\Model\InvoiceMaster;

/**
 * What may be paid on an invoice, and recording it: used by the single payment and the collection sheet,
 * so both follow the same limits. A payment is more than 0 and at most what is payable on its day; a
 * smaller one carries the rest to the next invoice as arrears.
 */
class Payments
{
    public const METHODS = ['Cash', 'Chalan'];

    /** What clears the invoice on $date: the net amount, with the late fee after the due date. */
    public function payableOn(InvoiceMaster $invoice, string $date): int
    {
        return (int) $invoice->net_amount + ($date > $invoice->getRawOriginal('due_date') ? (int) $invoice->late_fee : 0);
    }

    /** Why this amount cannot be recorded, or null. */
    public function problem(InvoiceMaster $invoice, string $date, int $amount): ?string
    {
        if ((int) $invoice->paid_amount > 0) {
            return 'This invoice is already paid. Remove that payment first to record a new one.';
        }
        $payable = $this->payableOn($invoice, $date);

        return $amount > $payable ? 'The amount payable on that day is Rs ' . number_format($payable) . '.' : null;
    }

    public function record(InvoiceMaster $invoice, string $date, int $amount, string $method, int $userId): void
    {
        $invoice->date_of_payment = $date;
        $invoice->paid_amount = $amount;
        $invoice->payment_type = $method;
        $invoice->updated_by = $userId;
        $invoice->save();
    }

    /** The student's newest invoice after this one, which carries this one's balance; or null. */
    public function newer(InvoiceMaster $invoice): ?int
    {
        return InvoiceMaster::query()->where('student_id', $invoice->student_id)->where('id', '>', $invoice->id)->max('id');
    }
}
