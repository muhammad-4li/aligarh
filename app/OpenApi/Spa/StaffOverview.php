<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffOverview', required: ['period', 'rules', 'kind', 'people', 'bands', 'average', 'attendance', 'appraised'])]
class StaffOverview
{
    #[OA\Property]
    public PerformancePeriod $period;

    #[OA\Property]
    public PerformanceRules $rules;

    #[OA\Schema(enum: ['teacher', 'employee'])]
    public string $kind;

    #[OA\Schema\Items(ref: StaffOverviewLine::class)]
    public array $people;

    #[OA\Schema\Items(ref: PerformanceBandCount::class)]
    public array $bands;

    #[OA\Property]
    public ?int $average;

    #[OA\Property]
    public ?float $attendance;

    #[OA\Property]
    public int $appraised;
}
