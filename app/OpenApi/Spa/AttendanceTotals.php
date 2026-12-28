<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AttendanceTotals', required: ['present', 'absent', 'leave', 'days', 'percent'])]
class AttendanceTotals
{
    #[OA\Property]
    public int $present;

    #[OA\Property]
    public int $absent;

    #[OA\Property]
    public int $leave;

    #[OA\Property]
    public int $days;

    #[OA\Schema(description: 'Present in percent of the days marked')]
    public ?float $percent;
}
