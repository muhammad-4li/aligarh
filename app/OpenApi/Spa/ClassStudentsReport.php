<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ClassStudentsReport', required: ['class', 'period', 'rules', 'students'])]
class ClassStudentsReport
{
    #[OA\Property]
    public IdName $class;

    #[OA\Property]
    public PerformancePeriod $period;

    #[OA\Property]
    public PerformanceRules $rules;

    #[OA\Schema\Items(ref: StudentPerformance::class)]
    public array $students;
}
