<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'PerformanceRulesResponse', required: ['data'])]
class PerformanceRulesResponse
{
    #[OA\Property]
    public PerformanceRules $data;
}
