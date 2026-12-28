<?php

namespace App\Services\Students;

use App\Support\ListQuery;
use Illuminate\Contracts\Database\Eloquent\Builder;

/**
 * The student list's filters that are more than "this column is that value": admission dates, age,
 * discount, fee status and missing details. A value that makes no sense is ignored, so a bad link shows
 * the whole list. Fee filters work only for users who see fees; for others they would give fees away.
 */
final class StudentFilters
{
    /** @param array<string, mixed> $filters */
    public static function apply(Builder $query, array $filters, bool $withFees): Builder
    {
        $filters = array_map(fn ($value) => is_scalar($value) ? trim((string) $value) : '', $filters);

        ListQuery::applyDates($query, ['from' => $filters['admitted_from'] ?? null, 'to' => $filters['admitted_to'] ?? null], 'students.date_of_admission');

        // Age in whole years today: "up to 8" keeps a child until the day they turn 9.
        if (preg_match('/^\d{1,2}$/', $filters['age_from'] ?? '')) {
            $query->where('students.date_of_birth', '<=', now()->subYearsNoOverflow((int) $filters['age_from'])->toDateString());
        }
        if (preg_match('/^\d{1,2}$/', $filters['age_to'] ?? '')) {
            $query->where('students.date_of_birth', '>', now()->subYearsNoOverflow((int) $filters['age_to'] + 1)->toDateString());
        }

        $missing = ['phone' => 'students.phone', 'photo' => 'students.image_dir'][$filters['missing'] ?? ''] ?? null;
        if ($missing !== null) {
            $query->where(fn ($inner) => $inner->whereNull($missing)->orWhere($missing, ''));
        }

        if (! $withFees) {
            return $query;
        }

        match ($filters['discount'] ?? null) {
            '1' => $query->where('students.discount', '>', 0),
            '0' => $query->where('students.discount', '<=', 0),
            default => null,
        };
        // As the list's fee badge: by the student's latest invoice.
        match ($filters['fee'] ?? null) {
            'unpaid' => self::latestInvoice($query, '<='),
            'paid' => self::latestInvoice($query, '>'),
            'none' => $query->whereNotExists(fn ($invoice) => $invoice->from('invoice_master')->whereColumn('invoice_master.student_id', 'students.id')),
            default => null,
        };

        return $query;
    }

    private static function latestInvoice(Builder $query, string $paid): void
    {
        $query->whereExists(fn ($invoice) => $invoice->from('invoice_master as latest')
            ->whereColumn('latest.student_id', 'students.id')
            ->whereRaw('latest.id = (select max(newest.id) from invoice_master as newest where newest.student_id = students.id)')
            ->where('latest.paid_amount', $paid, 0));
    }
}
