<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ClassReportResponse', required: ['data'])]
class ClassReportResponse
{
    #[OA\Property]
    public ClassReport $data;
}
