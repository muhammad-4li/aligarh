<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `name` is one word with no spaces. The role cannot be Developer. */
#[OA\Schema(component: 'StaffUserInput', required: ['type', 'person_id', 'name', 'email', 'password', 'password_confirmation', 'active', 'role_id', 'allow_session'])]
class StaffUserInput
{
    #[OA\Schema(type: 'string', enum: ['teacher', 'employee'])]
    public string $type;

    #[OA\Property]
    public int $person_id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public string $email;

    #[OA\Property]
    public string $password;

    #[OA\Property]
    public string $password_confirmation;

    #[OA\Property]
    public bool $active;

    #[OA\Property]
    public int $role_id;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'integer'))]
    public array $allow_session;
}
