<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'TimetableSubject', required: ['id', 'name', 'teacher'])]
class TimetableSubject
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?IdName $teacher;
}
