<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StudentReviewsInput', required: ['month', 'class_id', 'reviews'])]
class StudentReviewsInput
{
    #[OA\Schema(example: '2025-10')]
    public string $month;

    #[OA\Property]
    public int $class_id;

    #[OA\Property]
    public ?int $section_id;

    #[OA\Schema\Items(ref: StudentReviewInput::class)]
    public array $reviews;
}
