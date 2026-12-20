<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SubjectMarksInput', required: ['parts', 'students'])]
class SubjectMarksInput
{
    #[OA\Schema\Items(ref: MarkPart::class)]
    public array $parts;

    #[OA\Schema\Items(ref: StudentMarksInput::class)]
    public array $students;
}
