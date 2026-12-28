<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `ratings` null removes the student's review for the month. */
#[OA\Schema(component: 'StudentReviewInput', required: ['student_id', 'ratings'])]
class StudentReviewInput
{
    #[OA\Property]
    public int $student_id;

    #[OA\Property]
    public ?ReviewRatings $ratings;

    #[OA\Schema(maxLength: 500)]
    public ?string $comment;
}
