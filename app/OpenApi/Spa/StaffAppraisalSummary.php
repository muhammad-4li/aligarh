<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffAppraisalSummary', required: ['average', 'count', 'points', 'comment', 'history'])]
class StaffAppraisalSummary
{
    #[OA\Property]
    public float $average;

    #[OA\Property]
    public int $count;

    #[OA\Schema\Items(ref: ReviewPointAverage::class)]
    public array $points;

    #[OA\Property]
    public ?StaffAppraisalComment $comment;

    #[OA\Schema\Items(ref: StaffAppraisalLine::class)]
    public array $history;
}
