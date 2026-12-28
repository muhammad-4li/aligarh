<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StudentReviewsResponse', required: ['data'])]
class StudentReviewsResponse
{
    #[OA\Property]
    public StudentReviews $data;
}
