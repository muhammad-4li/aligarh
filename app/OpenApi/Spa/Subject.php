<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** A subject of a class. mark_parts split the marks of an examinable subject. */
#[OA\Schema(component: 'Subject', required: ['id', 'class_id', 'name', 'book', 'teacher', 'examinable', 'mark_parts'])]
class Subject
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public int $class_id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public string $book;

    #[OA\Property]
    public ?IdName $teacher;

    #[OA\Property]
    public bool $examinable;

    #[OA\Schema\Items(ref: MarkPart::class)]
    public array $mark_parts;
}
