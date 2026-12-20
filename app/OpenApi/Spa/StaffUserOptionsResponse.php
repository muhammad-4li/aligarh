<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffUserOptionsResponse', required: ['data'])]
class StaffUserOptionsResponse
{
    #[OA\Property]
    public StaffUserOptions $data;
}
