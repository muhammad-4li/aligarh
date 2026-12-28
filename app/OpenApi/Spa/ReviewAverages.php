<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ReviewAverages', required: ['average', 'months', 'points', 'comment'])]
class ReviewAverages
{
    #[OA\Property]
    public float $average;

    #[OA\Property]
    public int $months;

    #[OA\Schema\Items(ref: ReviewPointAverage::class)]
    public array $points;

    #[OA\Property]
    public ?ReviewComment $comment;
}
