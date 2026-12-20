<?php

namespace App\Console\Commands;

use App\Model\Landloard\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Finds fee invoices whose saved total does not match their fee lines, and can repair them.
 *
 * Before the bulk-invoice fix, bulk and group invoices could save a wrong total:
 * arrears were added twice to total_amount, and a one-time fee (e.g. Admission) was
 * counted once per month in total_amount and net_amount.
 *
 * The fee lines (invoice_details: tuition, arrears, additional fees) are correct, so:
 *   correct total = sum of the fee lines
 *   correct net   = correct total - discount
 *
 * Without --fix the command only reports; it never changes data.
 * Paid or part-paid invoices are only reported, unless --include-paid is given, because
 * changing what a parent already paid against is the school's decision.
 */
class CheckInvoiceTotals extends Command
{
    protected $signature = 'fees:check-invoice-totals
        {--tenants=* : Only these school (tenant) ids; default is every school}
        {--fix : Correct the totals of the invoices listed}
        {--include-paid : With --fix, also correct invoices that already have a payment}';

    protected $description = 'Report (and with --fix, repair) fee invoices whose total does not match their fee lines';

    public function handle(): int
    {
        $tenantIds = $this->option('tenants') ?: Tenant::pluck('id')->all();
        $fix = (bool) $this->option('fix');
        $includePaid = (bool) $this->option('include-paid');
        $totals = ['wrong' => 0, 'fixed' => 0, 'skipped_paid' => 0];

        if ($includePaid && ! $fix) {
            $this->warn('--include-paid only has an effect together with --fix.');
        }

        tenancy()->runForMultiple($tenantIds, function ($tenant) use ($fix, $includePaid, &$totals) {
            $rows = $this->wrongInvoices();

            $this->line('');
            $this->info("School: {$tenant->id} — " . count($rows) . ' invoice(s) with a wrong total');

            if (! $rows) {
                return;
            }

            $this->table(
                ['Invoice', 'GR No', 'Issued', 'Saved total', 'Lines total', 'Saved net', 'Correct net', 'Paid', 'Action'],
                array_map(function ($row) use ($fix, $includePaid, &$totals) {
                    $totals['wrong']++;
                    $paid = (int) $row->paid_amount > 0;
                    $action = 'report only';

                    if ($fix && $paid && ! $includePaid) {
                        $action = 'skipped (has payment)';
                        $totals['skipped_paid']++;
                    } elseif ($fix) {
                        DB::table('invoice_master')->where('id', $row->id)->update([
                            'total_amount' => $row->lines_total,
                            'net_amount' => $row->correct_net,
                            'updated_at' => now(),
                        ]);
                        $action = 'fixed';
                        $totals['fixed']++;
                    }

                    return [
                        $row->id, $row->gr_no, $row->date, $row->total_amount, $row->lines_total,
                        $row->net_amount, $row->correct_net, $row->paid_amount, $action,
                    ];
                }, $rows)
            );
        });

        $this->line('');
        $this->info("Wrong invoices: {$totals['wrong']}. Fixed: {$totals['fixed']}. Skipped because paid: {$totals['skipped_paid']}.");

        if (! $fix && $totals['wrong'] > 0) {
            $this->line('Nothing was changed. Back up the school databases, then run again with --fix to correct them.');
        }

        return self::SUCCESS;
    }

    /** @return array<int, object> */
    private function wrongInvoices(): array
    {
        return DB::table('invoice_master as im')
            ->join(
                DB::raw('(SELECT invoice_id, SUM(amount) AS lines_total FROM invoice_details GROUP BY invoice_id) AS d'),
                'd.invoice_id', '=', 'im.id'
            )
            ->select('im.id', 'im.gr_no', 'im.date', 'im.total_amount', 'im.net_amount', 'im.discount', 'im.paid_amount', 'd.lines_total')
            ->selectRaw('d.lines_total - COALESCE(im.discount, 0) AS correct_net')
            ->where(function ($query) {
                $query->whereColumn('im.total_amount', '<>', 'd.lines_total')
                    ->orWhereRaw('im.net_amount <> d.lines_total - COALESCE(im.discount, 0)');
            })
            ->orderBy('im.id')
            ->get()
            ->all();
    }
}
