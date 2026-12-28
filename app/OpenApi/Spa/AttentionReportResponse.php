<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AttentionReportResponse', required: ['data'])]
class AttentionReportResponse
{
    #[OA\Property]
    public AttentionReport $data;
}
