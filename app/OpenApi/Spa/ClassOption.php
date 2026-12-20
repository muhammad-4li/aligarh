<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** A new GR number is gr_prefix + the section's gr_part + "-" + the number typed. */
#[OA\Schema(component: 'ClassOption', required: ['id', 'name', 'gr_prefix', 'sections'])]
class ClassOption
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public string $gr_prefix;

    #[OA\Schema\Items(ref: SectionOption::class)]
    public array $sections;
}
