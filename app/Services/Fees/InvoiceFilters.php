<?php

namespace App\Services\Fees;

use App\Support\ListQuery;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * What the invoice list can be narrowed by. The list and "Print the class's invoices" share these rules,
 * so what is printed is what is on screen. A value that makes no sense is ignored, so a bad link shows
 * the whole list, not an error.
 */
final class InvoiceFilters
{
    /** The same four an invoice shows as its status; "unpaid" here includes the overdue ones. */
    public const STATUSES = ['unpaid', 'overdue', 'partly_paid', 'paid'];

    public const KEYS = [
        'class_id', 'section_id', 'guardian_id', 'student_id', 'status', 'from', 'to', 'due_from', 'due_to',
        'paid_from', 'paid_to', 'month', 'method', 'amount_from', 'amount_to', 'arrears',
    ];

    /** Payable on the day it was paid: the net amount, plus the late fee when that was after the due date. */
    private const PAYABLE = '(invoice_master.net_amount + CASE WHEN invoice_master.date_of_payment > invoice_master.due_date THEN invoice_master.late_fee ELSE 0 END)';

    /** @param array<string, mixed> $filters */
    public static function apply(Builder $query, array $filters): Builder
    {
        $filters = array_filter(
            array_map(fn ($value) => is_scalar($value) ? trim((string) $value) : '', array_intersect_key($filters, array_flip(self::KEYS))),
            fn (string $value) => $value !== '',
        );
        $number = fn (string $key): ?int => isset($filters[$key]) && preg_match('/^\d{1,10}$/', $filters[$key]) ? (int) $filters[$key] : null;

        foreach (['class_id', 'section_id', 'guardian_id'] as $key) {
            if (($id = $number($key)) !== null) {
                $query->whereHas('Student', fn ($student) => $student->where($key, $id));
            }
        }
        if (($id = $number('student_id')) !== null) {
            $query->where('invoice_master.student_id', $id);
        }

        match ($filters['status'] ?? null) {
            'paid' => $query->where('invoice_master.paid_amount', '>', 0)->whereRaw('invoice_master.paid_amount >= ' . self::PAYABLE),
            'partly_paid' => $query->where('invoice_master.paid_amount', '>', 0)->whereRaw('invoice_master.paid_amount < ' . self::PAYABLE),
            'unpaid' => $query->where('invoice_master.paid_amount', '<=', 0),
            'overdue' => $query->where('invoice_master.paid_amount', '<=', 0)->where('invoice_master.due_date', '<', now()->toDateString()),
            default => null,
        };

        ListQuery::applyDates($query, $filters, 'invoice_master.date');
        ListQuery::applyDates($query, ['from' => $filters['due_from'] ?? null, 'to' => $filters['due_to'] ?? null], 'invoice_master.due_date');
        if (isset($filters['paid_from']) || isset($filters['paid_to'])) {
            $query->where('invoice_master.paid_amount', '>', 0);
            ListQuery::applyDates($query, ['from' => $filters['paid_from'] ?? null, 'to' => $filters['paid_to'] ?? null], 'invoice_master.date_of_payment');
        }

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $filters['month'] ?? '')) {
            $first = CarbonImmutable::parse("{$filters['month']}-01");
            $query->whereHas('InvoiceMonths', fn ($month) => $month->where('month', '>=', $first->toDateString())->where('month', '<', $first->addMonth()->toDateString()));
        }
        if (in_array($filters['method'] ?? null, ['Cash', 'Chalan'], true)) {
            $query->where('invoice_master.paid_amount', '>', 0)->where('invoice_master.payment_type', $filters['method']);
        }
        if (($least = $number('amount_from')) !== null) {
            $query->where('invoice_master.net_amount', '>=', $least);
        }
        if (($most = $number('amount_to')) !== null) {
            $query->where('invoice_master.net_amount', '<=', $most);
        }
        $arrears = fn ($line) => $line->where('fee_name', 'Arrears')->where('amount', '>', 0);
        match ($filters['arrears'] ?? null) {
            '1' => $query->whereHas('InvoiceDetail', $arrears),
            '0' => $query->whereDoesntHave('InvoiceDetail', $arrears),
            default => null,
        };

        return $query;
    }
}
