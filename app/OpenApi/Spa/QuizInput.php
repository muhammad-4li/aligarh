<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `subject_id` is needed for a new quiz when the class has subjects. */
#[OA\Schema(component: 'QuizInput', required: ['title', 'date', 'class_id', 'total_marks'])]
class QuizInput
{
    #[OA\Schema(maxLength: 255)]
    public string $title;

    #[OA\Schema(format: 'date')]
    public string $date;

    #[OA\Property]
    public int $class_id;

    #[OA\Property]
    public ?int $section_id;

    #[OA\Property]
    public ?int $subject_id;

    #[OA\Property]
    public ?int $teacher_id;

    #[OA\Schema(maximum: 200)]
    public float $total_marks;
}
