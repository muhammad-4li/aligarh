<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'RoleResponse', required: ['data'])]
class RoleResponse
{
    #[OA\Property]
    public RoleDetail $data;
}
