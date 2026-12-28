<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'PerformanceRemark', required: ['key', 'text'])]
class PerformanceRemark
{
    #[OA\Property]
    public string $key;

    #[OA\Property]
    public string $text;
}
