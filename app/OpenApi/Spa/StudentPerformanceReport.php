<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StudentPerformanceReport', required: ['period', 'rules', 'student'])]
class StudentPerformanceReport
{
    #[OA\Property]
    public PerformancePeriod $period;

    #[OA\Property]
    public PerformanceRules $rules;

    #[OA\Property]
    public StudentPerformance $student;
}
