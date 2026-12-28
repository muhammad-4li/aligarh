<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'PerformanceBandCount', required: ['key', 'label', 'count'])]
class PerformanceBandCount
{
    #[OA\Schema(enum: ['excellent', 'good', 'satisfactory', 'needs_support'])]
    public string $key;

    #[OA\Property]
    public string $label;

    #[OA\Property]
    public int $count;
}
