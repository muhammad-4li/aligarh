<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** A class. A changed gr_prefix is used for new admissions only. */
#[OA\Schema(component: 'SchoolClass', required: ['id', 'name', 'numeric_name', 'gr_prefix', 'teacher', 'studying', 'subjects', 'sections'])]
class SchoolClass
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Schema(description: 'For ordering: 0 Prep, 1 Class 1')]
    public ?int $numeric_name;

    #[OA\Schema(description: 'Start of new GR numbers', example: 'C1')]
    public string $gr_prefix;

    #[OA\Property]
    public ?IdName $teacher;

    #[OA\Property]
    public int $studying;

    #[OA\Property]
    public int $subjects;

    #[OA\Schema\Items(ref: SectionDetail::class)]
    public array $sections;
}
