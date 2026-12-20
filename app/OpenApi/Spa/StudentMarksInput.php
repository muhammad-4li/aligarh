<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StudentMarksInput', required: ['id', 'marks'])]
class StudentMarksInput
{
    #[OA\Property]
    public int $id;

    #[OA\Schema\Items(ref: PartMark::class)]
    public array $marks;
}
