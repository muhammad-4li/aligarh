<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AttendanceMonthTotals', required: ['month', 'present', 'absent', 'leave', 'days', 'percent'])]
class AttendanceMonthTotals
{
    #[OA\Schema(example: '2025-10')]
    public string $month;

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
