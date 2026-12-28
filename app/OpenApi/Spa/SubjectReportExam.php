<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SubjectReportExam', required: ['id', 'name', 'date', 'sat', 'absent', 'average', 'highest', 'lowest', 'passed', 'pass_rate', 'grades'])]
class SubjectReportExam
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Schema(format: 'date')]
    public string $date;

    #[OA\Property]
    public int $sat;

    #[OA\Property]
    public int $absent;

    #[OA\Property]
    public ?float $average;

    #[OA\Property]
    public ?float $highest;

    #[OA\Property]
    public ?float $lowest;

    #[OA\Property]
    public int $passed;

    #[OA\Property]
    public ?float $pass_rate;

    #[OA\Schema\Items(ref: GradeCount::class)]
    public array $grades;
}
