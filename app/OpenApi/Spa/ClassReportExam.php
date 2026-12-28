<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ClassReportExam', required: ['id', 'name', 'date', 'average'])]
class ClassReportExam
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Schema(format: 'date')]
    public string $date;

    #[OA\Property]
    public ?float $average;
}
