<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `ignored` lists headings that are not in the template. */
#[OA\Schema(component: 'ImportRead', required: ['ignored', 'check'])]
class ImportRead
{
    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $ignored;

    #[OA\Property]
    public ImportCheckResult $check;
}
