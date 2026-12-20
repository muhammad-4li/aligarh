<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SubjectInput', required: ['class_id', 'name', 'book', 'examinable'])]
class SubjectInput
{
    #[OA\Property]
    public int $class_id;

    #[OA\Schema(maxLength: 64)]
    public string $name;

    #[OA\Property]
    public string $book;

    #[OA\Property]
    public ?int $teacher_id;

    #[OA\Property]
    public bool $examinable;

    #[OA\Schema\Items(ref: MarkPart::class)]
    public array $mark_parts;
}
