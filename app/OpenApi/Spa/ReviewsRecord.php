<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ReviewsRecord', required: ['done', 'expected'])]
class ReviewsRecord
{
    #[OA\Property]
    public int $done;

    #[OA\Property]
    public int $expected;
}
