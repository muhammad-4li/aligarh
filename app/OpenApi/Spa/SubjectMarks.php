<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `saved` is false until the first save; `parts` then come from the subject's usual mark parts (or one part of 100). */
#[OA\Schema(component: 'SubjectMarks', required: ['exam', 'subject', 'parts', 'total_marks', 'saved', 'students'])]
class SubjectMarks
{
    #[OA\Property]
    public IdName $exam;

    #[OA\Property]
    public MarksSubject $subject;

    #[OA\Schema\Items(ref: MarkPart::class)]
    public array $parts;

    #[OA\Property]
    public int $total_marks;

    #[OA\Property]
    public bool $saved;

    #[OA\Schema\Items(ref: StudentMarks::class)]
    public array $students;
}
