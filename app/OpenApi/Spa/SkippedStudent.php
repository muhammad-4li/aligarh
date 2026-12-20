<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SkippedStudent', required: ['student', 'reason'])]
class SkippedStudent
{
    #[OA\Property]
    public IdName $student;

    #[OA\Property]
    public string $reason;
}
