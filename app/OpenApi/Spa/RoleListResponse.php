<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'RoleListResponse', required: ['data'])]
class RoleListResponse
{
    #[OA\Schema\Items(ref: RoleSummary::class)]
    public array $data;
}
