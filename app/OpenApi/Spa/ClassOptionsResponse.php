<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ClassOptionsResponse', required: ['data'])]
class ClassOptionsResponse
{
    #[OA\Schema\Items(ref: ClassOption::class)]
    public array $data;
}
