<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'LowAttendanceStudent', required: ['id', 'name', 'gr_no', 'class', 'present', 'absent', 'leave', 'days', 'percent'])]
class LowAttendanceStudent
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?string $gr_no;

    #[OA\Property]
    public string $class;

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
