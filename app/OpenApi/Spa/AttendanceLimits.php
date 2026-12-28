<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AttendanceLimits', required: ['good', 'low'])]
class AttendanceLimits
{
    #[OA\Property]
    public int $good;

    #[OA\Property]
    public int $low;
}
