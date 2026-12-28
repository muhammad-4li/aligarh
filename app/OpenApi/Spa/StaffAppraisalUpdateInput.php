<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffAppraisalUpdateInput', required: ['date', 'ratings'])]
class StaffAppraisalUpdateInput
{
    #[OA\Schema(format: 'date')]
    public string $date;

    #[OA\Schema(type: 'object', additionalProperties: new OA\Schema(type: 'integer', minimum: 1, maximum: 5), example: ['teaching' => 4, 'class_control' => 5, 'planning' => 4, 'teamwork' => 5, 'punctuality' => 5])]
    public array $ratings;

    #[OA\Schema(maxLength: 1000)]
    public ?string $comment;
}
