<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `name` is the sign-in name. `person` is the teacher or employee it belongs to. `allow_session` = the sessions this sign-in may open. */
#[OA\Schema(component: 'StaffUser', required: ['id', 'name', 'email', 'type', 'person', 'role', 'active', 'allow_session'])]
class StaffUser
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public string $email;

    #[OA\Schema(type: 'string', enum: ['teacher', 'employee'])]
    public string $type;

    #[OA\Property]
    public ?IdName $person;

    #[OA\Property]
    public ?IdName $role;

    #[OA\Property]
    public bool $active;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'integer'))]
    public array $allow_session;
}
