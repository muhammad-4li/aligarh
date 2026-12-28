<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SubjectScore', required: ['id', 'score', 'status'])]
class SubjectScore
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public ?int $score;

    #[OA\Schema(enum: ['strong', 'steady', 'needs_work', 'absent'], description: '"absent": missed every paper, so there is no score')]
    public string $status;
}
