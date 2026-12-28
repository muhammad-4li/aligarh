<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** What the score is made of, in percent; null when there is no data. */
#[OA\Schema(component: 'PerformanceParts', required: ['exams', 'quizzes', 'attendance', 'reviews'])]
class PerformanceParts
{
    #[OA\Property]
    public ?float $exams;

    #[OA\Property]
    public ?float $quizzes;

    #[OA\Property]
    public ?float $attendance;

    #[OA\Schema(description: 'Average rating, 1 to 5')]
    public ?float $reviews;
}
