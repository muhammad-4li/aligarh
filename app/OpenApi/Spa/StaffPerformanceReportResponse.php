<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffPerformanceReportResponse', required: ['data'])]
class StaffPerformanceReportResponse
{
    #[OA\Property]
    public StaffPerformanceReport $data;
}
