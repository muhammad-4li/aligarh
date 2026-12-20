<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AttendanceSheetResponse', required: ['data'])]
class AttendanceSheetResponse
{
    #[OA\Property]
    public AttendanceSheet $data;
}
