<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `students` is how many students the class has for this exam. */
#[OA\Schema(component: 'ClassMarks', required: ['exam', 'class', 'students', 'subjects'])]
class ClassMarks
{
    #[OA\Property]
    public IdName $exam;

    #[OA\Property]
    public IdName $class;

    #[OA\Property]
    public int $students;

    #[OA\Schema\Items(ref: ClassMarksSubject::class)]
    public array $subjects;
}
