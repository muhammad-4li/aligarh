<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StudentAttendanceTotals', required: ['present', 'absent', 'leave', 'days', 'percent', 'months'])]
class StudentAttendanceTotals
{
    #[OA\Property]
    public int $present;

    #[OA\Property]
    public int $absent;

    #[OA\Property]
    public int $leave;

    #[OA\Property]
    public int $days;

    #[OA\Property]
    public ?float $percent;

    #[OA\Schema\Items(ref: AttendanceMonthTotals::class)]
    public array $months;
}
