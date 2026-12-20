<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `total_marks` adds up every subject with marks in the class. */
#[OA\Schema(component: 'ExamRemarks', required: ['total_marks', 'students'])]
class ExamRemarks
{
    #[OA\Property]
    public float $total_marks;

    #[OA\Schema\Items(ref: ExamRemarkRow::class)]
    public array $students;
}
