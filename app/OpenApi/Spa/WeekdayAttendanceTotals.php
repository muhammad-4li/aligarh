<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'WeekdayAttendanceTotals', required: ['weekday', 'present', 'absent', 'leave', 'days', 'percent'])]
class WeekdayAttendanceTotals
{
    #[OA\Schema(description: '1 is Monday')]
    public int $weekday;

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
}
