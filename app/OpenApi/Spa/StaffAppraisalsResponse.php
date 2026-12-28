<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffAppraisalsResponse', required: ['data'])]
class StaffAppraisalsResponse
{
    #[OA\Property]
    public StaffAppraisals $data;
}
