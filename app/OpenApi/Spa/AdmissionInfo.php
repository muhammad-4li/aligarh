<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `capacity` and `places_left` are null when the school has no limit. `default_fees` is what the admission form starts with. */
#[OA\Schema(component: 'AdmissionInfo', required: ['capacity', 'studying', 'places_left', 'default_fees'])]
class AdmissionInfo
{
    #[OA\Property]
    public ?int $capacity;

    #[OA\Property]
    public int $studying;

    #[OA\Property]
    public ?int $places_left;

    #[OA\Property]
    public FeeScenario $default_fees;
}
