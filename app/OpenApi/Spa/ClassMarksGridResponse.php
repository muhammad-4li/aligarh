<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ClassMarksGridResponse', required: ['data'])]
class ClassMarksGridResponse
{
    #[OA\Property]
    public ClassMarksGrid $data;
}
