<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ClassReportSubject', required: ['id', 'name', 'class_average', 'average', 'strong', 'needs_work'])]
class ClassReportSubject
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?float $class_average;

    #[OA\Schema(description: 'Of the students in the report')]
    public ?float $average;

    #[OA\Property]
    public int $strong;

    #[OA\Property]
    public int $needs_work;
}
