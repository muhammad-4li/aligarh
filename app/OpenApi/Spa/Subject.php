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

    #[OA\Schema(description: 'Lists only: periods a week on the timetable, all sections together')]
    public int $periods_per_week;

    #[OA\Schema(type: 'array', description: 'Lists only: who teaches it in each section, from the timetable', items: new OA\Schema(type: 'object', properties: [
        new OA\Property(property: 'section', schema: new OA\Schema(ref: IdName::class)),
        new OA\Property(property: 'teacher', schema: new OA\Schema(ref: IdName::class, nullable: true)),
        new OA\Property(property: 'periods', schema: new OA\Schema(type: 'integer')),
    ]))]
    public array $sections;
}
