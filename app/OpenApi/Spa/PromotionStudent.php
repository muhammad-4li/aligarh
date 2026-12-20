<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `moved` = already in the new session. */
#[OA\Schema(component: 'PromotionStudent', required: ['id', 'name', 'gr_no', 'father_name', 'section', 'moved'])]
class PromotionStudent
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
    public ?IdName $section;

    #[OA\Property]
    public bool $moved;
}
