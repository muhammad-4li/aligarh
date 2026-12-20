<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'QuizListResponse', required: ['data', 'meta'])]
class QuizListResponse
{
    #[OA\Schema\Items(ref: Quiz::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;
}
