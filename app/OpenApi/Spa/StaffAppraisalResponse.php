<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffAppraisalResponse', required: ['data'])]
class StaffAppraisalResponse
{
    #[OA\Property]
    public StaffAppraisal $data;
}
