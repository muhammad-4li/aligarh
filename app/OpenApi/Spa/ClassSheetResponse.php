<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ClassSheetResponse', required: ['data'])]
class ClassSheetResponse
{
    #[OA\Property]
    public ClassSheet $data;
}
