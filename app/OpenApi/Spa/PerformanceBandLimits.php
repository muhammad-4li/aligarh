<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** The lowest score of each band; anything lower needs support. */
#[OA\Schema(component: 'PerformanceBandLimits', required: ['excellent', 'good', 'satisfactory'])]
class PerformanceBandLimits
{
    #[OA\Property]
    public int $excellent;

    #[OA\Property]
    public int $good;

    #[OA\Property]
    public int $satisfactory;
}
