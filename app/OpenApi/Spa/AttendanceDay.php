<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** One group's attendance today. `marked` 0 means attendance is not taken yet. */
#[OA\Schema(component: 'AttendanceDay', required: ['total', 'marked', 'present', 'absent'])]
class AttendanceDay
{
    #[OA\Property]
    public int $total;

    #[OA\Property]
    public int $marked;

    #[OA\Property]
    public int $present;

    #[OA\Property]
    public int $absent;
}
