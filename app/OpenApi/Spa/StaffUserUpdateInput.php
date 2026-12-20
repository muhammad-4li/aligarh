<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Leave `password` out to keep it; changing it needs the "update password" permission. */
#[OA\Schema(component: 'StaffUserUpdateInput', required: ['active', 'role_id', 'allow_session'])]
class StaffUserUpdateInput
{
    #[OA\Property]
    public bool $active;

    #[OA\Property]
    public int $role_id;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'integer'))]
    public array $allow_session;

    #[OA\Property]
    public ?string $password;

    #[OA\Property]
    public ?string $password_confirmation;
}
