<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ReviewPointAverage', required: ['key', 'label', 'average'])]
class ReviewPointAverage
{
    #[OA\Property]
    public string $key;

    #[OA\Property]
    public string $label;

    #[OA\Property]
    public float $average;
}
