<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'RoleSummary', required: ['id', 'name', 'users', 'permissions', 'created_on'])]
class RoleSummary
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public int $users;

    #[OA\Property]
    public int $permissions;

    #[OA\Schema(type: 'string', format: 'date', nullable: true)]
    public ?string $created_on;
}
