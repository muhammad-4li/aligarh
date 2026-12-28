<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SubjectPerformance', required: ['id', 'name', 'exams', 'quizzes', 'score', 'change', 'marks', 'class_average', 'status', 'reasons'])]
class SubjectPerformance
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?float $exams;

    #[OA\Property]
    public ?float $quizzes;

    #[OA\Property]
    public ?int $score;

    #[OA\Schema(description: 'Points up or down since the exam before')]
    public ?float $change;

    #[OA\Schema\Items(ref: SubjectExamMark::class)]
    public array $marks;

    #[OA\Property]
    public ?float $class_average;

    #[OA\Schema(enum: ['strong', 'steady', 'needs_work', 'absent'], description: '"absent": missed every paper, so there is no score')]
    public string $status;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string', enum: ['low', 'below_class', 'drop']))]
    public array $reasons;
}
