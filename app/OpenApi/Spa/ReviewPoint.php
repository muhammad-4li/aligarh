<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Something a teacher rates, e.g. "homework" / "Homework". */
#[OA\Schema(component: 'ReviewPoint', required: ['key', 'label'])]
class ReviewPoint
{
    #[OA\Property]
    public string $key;

    #[OA\Property]
    public string $label;
}
