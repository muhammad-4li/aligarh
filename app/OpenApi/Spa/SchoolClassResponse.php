<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SchoolClassResponse', required: ['data'])]
class SchoolClassResponse
{
    #[OA\Property]
    public SchoolClass $data;
}
