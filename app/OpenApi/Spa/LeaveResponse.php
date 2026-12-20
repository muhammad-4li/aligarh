<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'LeaveResponse', required: ['data'])]
class LeaveResponse
{
    #[OA\Property]
    public Leave $data;
}
