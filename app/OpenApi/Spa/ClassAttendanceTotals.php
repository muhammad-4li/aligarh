<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ClassAttendanceTotals', required: ['id', 'name', 'present', 'absent', 'leave', 'days', 'percent'])]
class ClassAttendanceTotals
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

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
