<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffOverviewResponse', required: ['data'])]
class StaffOverviewResponse
{
    #[OA\Property]
    public StaffOverview $data;
}
