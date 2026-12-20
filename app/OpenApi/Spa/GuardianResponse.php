<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'GuardianResponse', required: ['data'])]
class GuardianResponse
{
    #[OA\Property]
    public Guardian $data;
}
