<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `cells` is keyed by column. On the marks sheet that is "<subject id>:<part name>", with a number, "A" for absent, or empty. */
#[OA\Schema(component: 'ClassMarksGridStudent', required: ['id', 'name', 'gr_no', 'section', 'cells'])]
class ClassMarksGridStudent
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property(nullable: true)]
    public ?string $gr_no;

    #[OA\Property(nullable: true)]
    public ?string $section;

    #[OA\Schema(type: 'object', additionalProperties: new OA\Schema(type: 'string'))]
    public object $cells;
}
