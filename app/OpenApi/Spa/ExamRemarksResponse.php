<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ExamRemarksResponse', required: ['data'])]
class ExamRemarksResponse
{
    #[OA\Property]
    public ExamRemarks $data;
}
