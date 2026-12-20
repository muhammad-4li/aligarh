<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SchoolClassesResponse', required: ['data'])]
class SchoolClassesResponse
{
    #[OA\Schema\Items(ref: SchoolClass::class)]
    public array $data;
}
