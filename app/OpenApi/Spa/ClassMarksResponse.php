<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ClassMarksResponse', required: ['data'])]
class ClassMarksResponse
{
    #[OA\Property]
    public ClassMarks $data;
}
