<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'QuizMarkInput', required: ['student_id', 'present', 'marks'])]
class QuizMarkInput
{
    #[OA\Property]
    public int $student_id;

    #[OA\Property]
    public bool $present;

    #[OA\Schema(type: 'number', nullable: true)]
    public ?float $marks;
}
