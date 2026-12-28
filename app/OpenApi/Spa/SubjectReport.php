<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SubjectReport', required: ['class', 'subject', 'period', 'rules', 'average', 'quiz_average', 'exams', 'students'])]
class SubjectReport
{
    #[OA\Property]
    public IdName $class;

    #[OA\Property]
    public IdName $subject;

    #[OA\Property]
    public PerformancePeriod $period;

    #[OA\Property]
    public PerformanceRules $rules;

    #[OA\Property]
    public ?int $average;

    #[OA\Property]
    public ?float $quiz_average;

    #[OA\Schema\Items(ref: SubjectReportExam::class)]
    public array $exams;

    #[OA\Schema\Items(ref: SubjectReportStudent::class)]
    public array $students;
}
