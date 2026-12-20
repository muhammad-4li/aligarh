<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'GuardianChild', required: ['id', 'name', 'gr_no', 'relation', 'gender', 'class', 'section', 'active', 'photo_url'])]
class GuardianChild
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?string $gr_no;

    #[OA\Schema(example: 'Father')]
    public ?string $relation;

    #[OA\Property]
    public ?string $gender;

    #[OA\Property]
    public ?IdName $class;

    #[OA\Property]
    public ?IdName $section;

    #[OA\Property]
    public bool $active;

    #[OA\Property]
    public ?string $photo_url;

    #[OA\Schema(ref: Money::class, description: 'Only for users who see fees')]
    public string $monthly_fee;
}
