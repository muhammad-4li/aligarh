<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `kind` is one of the school's exam kinds (one exam of each kind per session). `has_results` is true once marks are entered. */
#[OA\Schema(component: 'Exam', required: ['id', 'name', 'kind', 'description', 'start_date', 'end_date', 'active', 'has_results'])]
class Exam
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public IdName $kind;

    #[OA\Property]
    public ?string $description;

    #[OA\Schema(format: 'date')]
    public string $start_date;

    #[OA\Schema(format: 'date')]
    public string $end_date;

    #[OA\Schema(description: 'Only active exams take marks and show in reports')]
    public bool $active;

    #[OA\Property]
    public bool $has_results;
}
