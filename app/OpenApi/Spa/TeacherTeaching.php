<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'TeacherTeaching', required: ['periods', 'periods_average', 'days', 'subjects', 'average', 'others', 'pass_rate', 'results'])]
class TeacherTeaching
{
    #[OA\Schema(description: 'A week, on the timetable')]
    public int $periods;

    #[OA\Schema(description: 'Of all teachers on the timetable')]
    public ?float $periods_average;

    #[OA\Schema\Items(ref: TeacherDay::class)]
    public array $days;

    #[OA\Schema\Items(ref: TeacherSubject::class)]
    public array $subjects;

    #[OA\Property]
    public ?float $average;

    #[OA\Property]
    public ?float $others;

    #[OA\Property]
    public ?float $pass_rate;

    #[OA\Property]
    public ?float $results;
}
