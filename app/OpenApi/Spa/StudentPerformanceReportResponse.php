<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StudentPerformanceReportResponse', required: ['data'])]
class StudentPerformanceReportResponse
{
    #[OA\Property]
    public StudentPerformanceReport $data;
}
