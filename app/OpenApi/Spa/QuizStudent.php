<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `present` is null when no mark is saved; `marks` is null for an absent student. */
#[OA\Schema(component: 'QuizStudent', required: ['id', 'name', 'gr_no', 'present', 'marks'])]
class QuizStudent
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?string $gr_no;

    #[OA\Property]
    public ?bool $present;

    #[OA\Schema(type: 'number', nullable: true)]
    public ?float $marks;
}
