<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MeResponse', required: ['data'])]
class MeResponse
{
    #[OA\Schema(ref: Me::class)]
    public Me $data;
}
