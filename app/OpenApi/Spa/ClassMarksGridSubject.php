<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ClassMarksGridSubject', required: ['id', 'name', 'parts', 'total_marks'])]
class ClassMarksGridSubject
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Schema\Items(ref: MarkPart::class)]
    public array $parts;

    #[OA\Property]
    public int $total_marks;
}
