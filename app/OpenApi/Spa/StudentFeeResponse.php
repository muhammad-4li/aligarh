<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StudentFeeResponse', required: ['data'])]
class StudentFeeResponse
{
    #[OA\Property]
    public StudentFee $data;
}
