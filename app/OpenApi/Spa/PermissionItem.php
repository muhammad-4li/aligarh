<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `needs` = permissions given along with this one. */
#[OA\Schema(component: 'PermissionItem', required: ['name', 'label', 'needs'])]
class PermissionItem
{
    #[OA\Property]
    public string $name;

    #[OA\Property]
    public string $label;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $needs;
}
