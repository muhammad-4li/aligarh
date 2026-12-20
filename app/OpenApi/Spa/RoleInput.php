<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `name` is used only when adding a role. The permissions each ticked one needs are added too. */
#[OA\Schema(component: 'RoleInput', required: ['permissions'])]
class RoleInput
{
    #[OA\Property]
    public string $name;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $permissions;

    #[OA\Property]
    public bool $apply_to_all_roles;
}
