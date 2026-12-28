<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ClassReport', required: ['class', 'period', 'rules', 'students', 'subjects', 'exams', 'bands', 'average', 'attendance'])]
class ClassReport
{
    #[OA\Property]
    public IdName $class;

    #[OA\Property]
    public PerformancePeriod $period;

    #[OA\Property]
    public PerformanceRules $rules;

    #[OA\Schema\Items(ref: ClassReportStudent::class)]
    public array $students;

    #[OA\Schema\Items(ref: ClassReportSubject::class)]
    public array $subjects;

    #[OA\Schema\Items(ref: ClassReportExam::class)]
    public array $exams;

    #[OA\Schema\Items(ref: PerformanceBandCount::class)]
    public array $bands;

    #[OA\Property]
    public ?int $average;

    #[OA\Property]
    public ?float $attendance;
}
