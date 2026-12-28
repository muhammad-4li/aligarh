<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'PerformanceStudent', required: ['id', 'name', 'gr_no', 'father_name', 'photo_url', 'class', 'section'])]
class PerformanceStudent
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?string $gr_no;

    #[OA\Property]
    public ?string $father_name;

    #[OA\Property]
    public ?string $photo_url;

    #[OA\Property]
    public IdName $class;

    #[OA\Property]
    public ?IdName $section;
}
