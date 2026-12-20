<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SubjectsResponse', required: ['data'])]
class SubjectsResponse
{
    #[OA\Schema\Items(ref: Subject::class)]
    public array $data;
}
