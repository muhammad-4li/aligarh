<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'GuardianOption', required: ['id', 'name', 'phone', 'email'])]
class GuardianOption
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?string $phone;

    #[OA\Property]
    public ?string $email;
}
