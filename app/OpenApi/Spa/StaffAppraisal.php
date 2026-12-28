<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffAppraisal', required: ['id', 'date', 'ratings', 'average', 'comment', 'by'])]
class StaffAppraisal
{
    #[OA\Property]
    public int $id;

    #[OA\Schema(format: 'date')]
    public string $date;

    #[OA\Schema(type: 'object', additionalProperties: new OA\Schema(type: 'integer', minimum: 1, maximum: 5), example: ['teaching' => 4, 'class_control' => 5, 'planning' => 4, 'teamwork' => 5, 'punctuality' => 5])]
    public array $ratings;

    #[OA\Property]
    public float $average;

    #[OA\Property]
    public ?string $comment;

    #[OA\Property]
    public ?string $by;
}
