<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ExamRemarksInput', required: ['class_id', 'remarks'])]
class ExamRemarksInput
{
    #[OA\Property]
    public int $class_id;

    #[OA\Schema\Items(ref: ExamRemarkInput::class)]
    public array $remarks;
}
