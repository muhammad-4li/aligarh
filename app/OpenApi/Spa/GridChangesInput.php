<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Only the cells that were changed. Problems come back as errors named "<row>|<column>". */
#[OA\Schema(component: 'GridChangesInput', required: ['changes'])]
class GridChangesInput
{
    #[OA\Schema\Items(ref: GridChange::class)]
    public array $changes;
}
