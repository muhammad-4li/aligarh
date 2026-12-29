<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `id` is the row number in the file; `cells` is keyed by column. */
#[OA\Schema(component: 'ImportRow', required: ['id', 'cells'])]
class ImportRow
{
    #[OA\Property]
    public int $id;

    #[OA\Schema(type: 'object', additionalProperties: new OA\Schema(type: 'string'))]
    public object $cells;
}
