<?php

namespace App\Http\Resources\Spa\Students;

use App\Support\Dates;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One fee invoice of a student. `total` is after discount and without arrears;
 * `net` includes arrears carried from earlier invoices (what the fee voucher asks for).
 *
 * @mixin \App\Model\InvoiceMaster
 */
class StudentInvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $net = (int) $this->net_amount;
        $paid = (int) $this->paid_amount;
        $paidOn = Dates::iso($this->getRawOriginal('date_of_payment'));

        return [
            'id' => $this->id,
            'month' => substr((string) Dates::iso($this->getRawOriginal('payment_month')), 0, 7) ?: null,
            'months' => $this->InvoiceMonths->map(fn ($month) => substr((string) Dates::iso($month->getRawOriginal('month')), 0, 7))->filter()->values(),
            'issued_on' => Dates::iso($this->getRawOriginal('date')),
            'due_date' => Dates::iso($this->getRawOriginal('due_date')),
            'total' => Money::toApi((int) $this->total_amount - (int) $this->discount),
            'discount' => Money::toApi($this->discount),
            'net' => Money::toApi($net),
            'paid' => Money::toApi($paid),
            'balance' => Money::toApi(max($net - $paid, 0)),
            'status' => $paid <= 0 ? 'unpaid' : ($paid < $net ? 'partly_paid' : 'paid'),
            'paid_on' => $paid > 0 ? $paidOn : null,
            // Only on lists that mix students (a guardian's invoices).
            'student' => $this->whenLoaded('Student', fn () => $this->Student ? ['id' => $this->Student->id, 'name' => $this->Student->name] : null),
        ];
    }
}
