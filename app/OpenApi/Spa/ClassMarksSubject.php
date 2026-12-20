<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `entered` counts the students who have marks for the subject. */
#[OA\Schema(component: 'ClassMarksSubject', required: ['id', 'name', 'parts', 'total_marks', 'entered'])]
class ClassMarksSubject
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Schema\Items(ref: MarkPart::class)]
    public array $parts;

    #[OA\Property]
    public int $total_marks;

    #[OA\Property]
    public int $entered;
}
