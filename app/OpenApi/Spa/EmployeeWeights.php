<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'EmployeeWeights', required: ['appraisal', 'attendance'])]
class EmployeeWeights
{
    #[OA\Property]
    public int $appraisal;

    #[OA\Property]
    public int $attendance;
}
