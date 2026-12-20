<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `regular` = students without a fee discount, `discounted` = with one. `vacant` = capacity - studying (below zero when over). */
#[OA\Schema(component: 'SeatsRow', required: ['class', 'section', 'capacity', 'regular', 'discounted', 'studying', 'vacant'])]
class SeatsRow
{
    #[OA\Property]
    public IdName $class;

    #[OA\Property]
    public SeatsSection $section;

    #[OA\Property]
    public int $capacity;

    #[OA\Property]
    public SeatsCounts $regular;

    #[OA\Property]
    public SeatsCounts $discounted;

    #[OA\Property]
    public int $studying;

    #[OA\Property]
    public int $vacant;
}
