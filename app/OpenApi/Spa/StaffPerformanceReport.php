<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffPerformanceReport', required: ['period', 'rules', 'staff'])]
class StaffPerformanceReport
{
    #[OA\Property]
    public PerformancePeriod $period;

    #[OA\Property]
    public PerformanceRules $rules;

    #[OA\Property]
    public StaffPerformance $staff;
}
