<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `marks` is null when not entered; an absent part counts 0. */
#[OA\Schema(component: 'PartMark', required: ['marks', 'present'])]
class PartMark
{
    #[OA\Schema(type: 'number', nullable: true)]
    public ?float $marks;

    #[OA\Property]
    public bool $present;
}
