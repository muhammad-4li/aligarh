<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `gr_part` is the section's nick name, the middle of a new GR number. */
#[OA\Schema(component: 'SectionOption', required: ['id', 'name', 'gr_part'])]
class SectionOption
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public string $gr_part;
}
