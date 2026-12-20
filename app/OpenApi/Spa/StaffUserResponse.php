<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffUserResponse', required: ['data'])]
class StaffUserResponse
{
    #[OA\Property]
    public StaffUser $data;
}
