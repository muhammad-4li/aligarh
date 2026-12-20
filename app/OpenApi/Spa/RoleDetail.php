<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'RoleDetail', required: ['id', 'name', 'users', 'permissions'])]
class RoleDetail
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public int $users;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $permissions;
}
