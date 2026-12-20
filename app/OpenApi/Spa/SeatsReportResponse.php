<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SeatsReportResponse', required: ['data'])]
class SeatsReportResponse
{
    #[OA\Property]
    public SeatsReport $data;
}
