<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `skipped` says what was left out, and why. */
#[OA\Schema(component: 'CopyResult', required: ['made', 'skipped'])]
class CopyResult
{
    #[OA\Property]
    public int $made;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $skipped;
}
