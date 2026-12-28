<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StudentReviews', required: ['month', 'points', 'students'])]
class StudentReviews
{
    #[OA\Schema(example: '2025-10')]
    public string $month;

    #[OA\Schema\Items(ref: ReviewPoint::class)]
    public array $points;

    #[OA\Schema\Items(ref: ReviewStudent::class)]
    public array $students;
}
