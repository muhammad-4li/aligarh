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

    #[OA\Schema(type: 'array', description: 'The children studying now, with their class', items: new OA\Schema(type: 'object', properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer')),
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
        new OA\Property(property: 'class', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'photo_url', schema: new OA\Schema(type: 'string', nullable: true)),
    ]))]
    public array $studying;
}
