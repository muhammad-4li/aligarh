<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `allowed` = permissions of the modules the school uses. */
#[OA\Schema(component: 'ModuleSettings', required: ['groups', 'allowed'])]
class ModuleSettings
{
    #[OA\Schema\Items(ref: PermissionGroup::class)]
    public array $groups;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $allowed;
}
