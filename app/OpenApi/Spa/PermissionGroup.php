<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'PermissionGroup', required: ['module', 'permissions'])]
class PermissionGroup
{
    #[OA\Property]
    public string $module;

    #[OA\Schema\Items(ref: PermissionItem::class)]
    public array $permissions;
}
