<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** When a subject is strong or needs work, in points. */
#[OA\Schema(component: 'SubjectLimits', required: ['strong', 'weak', 'below_class', 'drop'])]
class SubjectLimits
{
    #[OA\Property]
    public int $strong;

    #[OA\Property]
    public int $weak;

    #[OA\Property]
    public int $below_class;

    #[OA\Property]
    public int $drop;
}
