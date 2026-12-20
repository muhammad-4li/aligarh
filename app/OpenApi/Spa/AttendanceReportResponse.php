<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AttendanceReportResponse', required: ['data'])]
class AttendanceReportResponse
{
    #[OA\Property]
    public AttendanceReport $data;
}
