<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Each from 1 (poor) to 5 (excellent). */
#[OA\Schema(component: 'ReviewRatings', required: ['participation', 'homework', 'behaviour', 'effort', 'punctuality'])]
class ReviewRatings
{
    #[OA\Schema(minimum: 1, maximum: 5)]
    public int $participation;

    #[OA\Schema(minimum: 1, maximum: 5)]
    public int $homework;

    #[OA\Schema(minimum: 1, maximum: 5)]
    public int $behaviour;

    #[OA\Schema(minimum: 1, maximum: 5)]
    public int $effort;

    #[OA\Schema(minimum: 1, maximum: 5)]
    public int $punctuality;
}
