<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'DashboardResponse', required: ['data'])]
class DashboardResponse
{
    #[OA\Schema(ref: Dashboard::class)]
    public Dashboard $data;
}
