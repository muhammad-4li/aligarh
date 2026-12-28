<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AttendanceAnalysisResponse', required: ['data'])]
class AttendanceAnalysisResponse
{
    #[OA\Property]
    public AttendanceAnalysis $data;
}
