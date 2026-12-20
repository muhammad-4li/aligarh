<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'GuardianListItem', required: ['id', 'name', 'phone', 'email', 'address', 'profession', 'children_studying', 'children'])]
class GuardianListItem
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?string $phone;

    #[OA\Property]
    public ?string $email;

    #[OA\Property]
    public ?string $address;

    #[OA\Property]
    public ?string $profession;

    #[OA\Schema(description: 'Children studying now')]
    public int $children_studying;

    #[OA\Schema(description: 'All children, including those who left')]
    public int $children;
}
