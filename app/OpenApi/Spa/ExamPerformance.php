<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ExamPerformance', required: ['id', 'name', 'date', 'obtained', 'total', 'percent', 'grade', 'absent', 'class_average'])]
class ExamPerformance
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Schema(format: 'date')]
    public string $date;

    #[OA\Property]
    public float $obtained;

    #[OA\Property]
    public float $total;

    #[OA\Schema(description: 'As on the result card')]
    public ?float $percent;

    #[OA\Property(description: 'As on the result card: F when any subject is failed')]
    public ?string $grade;

    #[OA\Schema(description: 'Missed every paper')]
    public bool $absent;

    #[OA\Property]
    public ?float $class_average;
}
