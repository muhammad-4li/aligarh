<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ExamResponse', required: ['data'])]
class ExamResponse
{
    #[OA\Property]
    public Exam $data;
}
