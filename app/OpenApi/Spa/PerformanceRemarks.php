<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Written by fixed rules from the figures, most important first. */
#[OA\Schema(component: 'PerformanceRemarks', required: ['strengths', 'concerns', 'suggestions'])]
class PerformanceRemarks
{
    #[OA\Schema\Items(ref: PerformanceRemark::class)]
    public array $strengths;

    #[OA\Schema\Items(ref: PerformanceRemark::class)]
    public array $concerns;

    #[OA\Schema\Items(ref: PerformanceRemark::class)]
    public array $suggestions;
}
