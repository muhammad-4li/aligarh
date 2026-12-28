<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'TeacherSubject', required: ['id', 'name', 'class', 'students', 'average', 'others', 'pass_rate', 'before', 'now'])]
class TeacherSubject
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public string $class;

    #[OA\Property]
    public int $students;

    #[OA\Property]
    public float $average;

    #[OA\Schema(description: 'Average of the same class in the subjects of other teachers')]
    public ?float $others;

    #[OA\Property]
    public ?float $pass_rate;

    #[OA\Schema(description: 'Average in the exam before the last')]
    public ?float $before;

    #[OA\Schema(description: 'Average in the last exam')]
    public ?float $now;
}
