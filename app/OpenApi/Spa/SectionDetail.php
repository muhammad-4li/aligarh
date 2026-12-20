<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SectionDetail', required: ['id', 'class_id', 'name', 'nick_name', 'capacity', 'teacher', 'studying'])]
class SectionDetail
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public int $class_id;

    #[OA\Schema(example: 'Section A')]
    public string $name;

    #[OA\Schema(description: 'Short name, the middle of new GR numbers', example: 'A')]
    public string $nick_name;

    #[OA\Schema(description: '0 when no limit is set')]
    public int $capacity;

    #[OA\Property]
    public ?IdName $teacher;

    #[OA\Schema(description: 'Students studying in it now')]
    public int $studying;
}
