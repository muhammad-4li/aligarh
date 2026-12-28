<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ClassStudentsReportResponse', required: ['data'])]
class ClassStudentsReportResponse
{
    #[OA\Property]
    public ClassStudentsReport $data;
}
