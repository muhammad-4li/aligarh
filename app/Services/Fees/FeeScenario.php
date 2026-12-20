<?php

namespace App\Services\Fees;

use App\Model\AdditionalFee;
use App\Model\Student;
use App\Support\TenantSettings;
use Illuminate\Support\Facades\DB;

/**
 * The school's default fees (the "fee scenario"), saved per school in tenant_settings under "feeses"
 * in the same shape the classic screen saves, so both screens read and write the same values.
 *
 *  - For new students: the defaults the admission form starts with.
 *  - For all students: every studying student gets these fees now, the same as the classic
 *    "Apply to all students" (tuition, late fee and other fees replaced; the student's own discount kept;
 *    total = tuition + the other fees that are on; net = total - discount). The defaults are not changed.
 */
class FeeScenario
{
    public function __construct(private TenantSettings $settings) {}

    /** @return array{tuition_fee:int, late_fee:int, additional_fees: list<array{name:string, amount:int, one_time:bool, active:bool}>} */
    public function current(): array
    {
        $saved = config('feeses') ?? [];
        $others = $saved['additional_fee'] ?? [];
        if (is_string($others)) {
            $others = json_decode($others, true) ?: [];
        }

        return [
            'tuition_fee' => (int) ($saved['compulsory']['tuition_fee'] ?? 0),
            'late_fee' => (int) ($saved['compulsory']['late_fee'] ?? 0),
            'additional_fees' => array_values(array_map(fn (array $fee) => [
                'name' => (string) ($fee['fee_name'] ?? ''),
                'amount' => (int) ($fee['amount'] ?? 0),
                'one_time' => (bool) ($fee['onetime'] ?? false),
                'active' => (bool) ($fee['active'] ?? false),
            ], is_array($others) ? $others : [])),
        ];
    }

    /** Total a student pays each month under these fees, before their own discount. */
    public static function total(array $fees): int
    {
        return (int) $fees['tuition_fee'] + (int) collect($fees['additional_fees'])->where('active', true)->sum('amount');
    }

    public function saveForNewStudents(array $fees): void
    {
        $this->settings->put('feeses', [
            'compulsory' => ['tuition_fee' => (int) $fees['tuition_fee'], 'late_fee' => (int) $fees['late_fee']],
            'additional_fee' => json_encode(array_map(fn (array $fee) => [
                'fee_name' => $fee['name'],
                'amount' => (int) $fee['amount'],
                'active' => $fee['active'] ? 1 : 0,
                'onetime' => $fee['one_time'] ? 1 : 0,
            ], array_values($fees['additional_fees']))),
        ]);
    }

    /** @return int how many students were changed */
    public function applyToAllStudents(array $fees): int
    {
        $total = self::total($fees);

        return DB::transaction(function () use ($fees, $total) {
            $count = 0;
            Student::query()->active()->chunkById(200, function ($students) use ($fees, $total, &$count) {
                foreach ($students as $student) {
                    $student->tuition_fee = (int) $fees['tuition_fee'];
                    $student->total_amount = $total;
                    $student->net_amount = $total - (int) $student->discount;
                    $student->late_fee = (int) $fees['late_fee'];
                    $student->save();

                    $student->AdditionalFee()->delete();
                    foreach ($fees['additional_fees'] as $fee) {
                        $row = new AdditionalFee();
                        $row->forceFill([
                            'student_id' => $student->id,
                            'fee_name' => $fee['name'],
                            'amount' => (int) $fee['amount'],
                            'onetime' => $fee['one_time'] ? 1 : 0,
                            'active' => $fee['active'] ? 1 : 0,
                        ])->save();
                    }
                    $count++;
                }
            });

            return $count;
        });
    }

    /** Studying students whose own discount is more than $total, so their net would be below zero. */
    public function discountsOver(int $total): int
    {
        return Student::query()->active()->where('discount', '>', $total)->count();
    }
}
