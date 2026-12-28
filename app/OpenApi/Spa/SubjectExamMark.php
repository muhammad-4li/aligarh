<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SubjectExamMark', required: ['exam_id', 'obtained', 'total', 'absent', 'percent', 'grade'])]
class SubjectExamMark
{
    #[OA\Property]
    public int $exam_id;

    #[OA\Property]
    public float $obtained;

    #[OA\Property]
    public float $total;

    #[OA\Property]
    public bool $absent;

    #[OA\Property]
    public ?float $percent;

    #[OA\Property]
    public ?string $grade;
}
