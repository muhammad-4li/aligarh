<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'GradesResponse', required: ['data'])]
class GradesResponse
{
    #[OA\Schema\Items(ref: GradeRow::class)]
    public array $data;
}
