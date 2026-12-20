<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `capacity` and `places_left` are null when the school has no limit. */
#[OA\Schema(component: 'AdmissionInfo', required: ['capacity', 'studying', 'places_left'])]
class AdmissionInfo
{
    #[OA\Property]
    public ?int $capacity;

    #[OA\Property]
    public int $studying;

    #[OA\Property]
    public ?int $places_left;
}
