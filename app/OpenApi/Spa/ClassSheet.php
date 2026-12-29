<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ClassSheet', required: ['class', 'students'])]
class ClassSheet
{
    #[OA\Property]
    public IdName $class;

    #[OA\Schema\Items(ref: ClassMarksGridStudent::class)]
    public array $students;
}
