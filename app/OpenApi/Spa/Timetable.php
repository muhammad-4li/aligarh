<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `subjects` are the class's subjects (with their usual teacher), for adding periods. */
#[OA\Schema(component: 'Timetable', required: ['class', 'subjects', 'sections'])]
class Timetable
{
    #[OA\Property]
    public IdName $class;

    #[OA\Schema\Items(ref: TimetableSubject::class)]
    public array $subjects;

    #[OA\Schema\Items(ref: TimetableSection::class)]
    public array $sections;
}
