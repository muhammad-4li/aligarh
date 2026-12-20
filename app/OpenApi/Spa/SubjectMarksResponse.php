<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SubjectMarksResponse', required: ['data'])]
class SubjectMarksResponse
{
    #[OA\Property]
    public SubjectMarks $data;
}
