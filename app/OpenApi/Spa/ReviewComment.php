<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ReviewComment', required: ['month', 'text'])]
class ReviewComment
{
    #[OA\Schema(example: '2025-10')]
    public string $month;

    #[OA\Property]
    public string $text;
}
