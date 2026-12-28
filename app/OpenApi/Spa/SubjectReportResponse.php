<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SubjectReportResponse', required: ['data'])]
class SubjectReportResponse
{
    #[OA\Property]
    public SubjectReport $data;
}
