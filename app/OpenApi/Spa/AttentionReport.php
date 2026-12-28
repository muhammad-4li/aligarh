<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AttentionReport', required: ['period', 'rules', 'looked_at', 'students'])]
class AttentionReport
{
    #[OA\Property]
    public PerformancePeriod $period;

    #[OA\Property]
    public PerformanceRules $rules;

    #[OA\Schema(description: 'How many students were checked')]
    public int $looked_at;

    #[OA\Schema\Items(ref: AttentionStudent::class)]
    public array $students;
}
