<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MeUser', required: ['id', 'name', 'email', 'type', 'is_developer'])]
class MeUser
{
    #[OA\Property]
    public int $id;

    #[OA\Schema(example: 'admin')]
    public string $name;

    #[OA\Schema(format: 'email')]
    public string $email;

    #[OA\Schema(enum: ['employee', 'teacher'])]
    public string $type;

    /** Developers see every module, whatever the school has switched on. */
    #[OA\Property]
    public bool $is_developer;
}
