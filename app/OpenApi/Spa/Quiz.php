<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `section` null means the whole class; `subject` is null for quizzes saved before subjects were asked for. `marked` counts the students with a saved mark (absent included). */
#[OA\Schema(component: 'Quiz', required: ['id', 'title', 'date', 'class', 'section', 'subject', 'teacher', 'total_marks', 'marked'])]
class Quiz
{
    #[OA\Schema(format: 'uuid')]
    public string $id;

    #[OA\Property]
    public string $title;

    #[OA\Schema(format: 'date')]
    public string $date;

    #[OA\Property]
    public ?IdName $class;

    #[OA\Property]
    public ?IdName $section;

    #[OA\Property]
    public ?IdName $subject;

    #[OA\Property]
    public ?IdName $teacher;

    #[OA\Property]
    public float $total_marks;

    #[OA\Property]
    public int $marked;
}
