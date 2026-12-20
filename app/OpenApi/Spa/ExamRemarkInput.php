<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ExamRemarkInput', required: ['student_id', 'remarks'])]
class ExamRemarkInput
{
    #[OA\Property]
    public int $student_id;

    #[OA\Schema(maxLength: 4096)]
    public ?string $remarks;
}
