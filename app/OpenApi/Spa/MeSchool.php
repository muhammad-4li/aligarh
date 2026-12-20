<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MeSchool', required: ['id', 'name', 'title', 'logo_url'])]
class MeSchool
{
    #[OA\Schema(example: 'demo')]
    public string $id;

    #[OA\Property]
    public ?string $name;

    #[OA\Property]
    public ?string $title;

    #[OA\Schema(format: 'uri')]
    public ?string $logo_url;
}
