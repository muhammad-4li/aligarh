<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ClassMarksGrid', required: ['exam', 'class', 'subjects', 'students'])]
class ClassMarksGrid
{
    #[OA\Property]
    public IdName $exam;

    #[OA\Property]
    public IdName $class;

    #[OA\Schema\Items(ref: ClassMarksGridSubject::class)]
    public array $subjects;

    #[OA\Schema\Items(ref: ClassMarksGridStudent::class)]
    public array $students;
}
