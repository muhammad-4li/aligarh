<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ClassOption', required: ['id', 'name', 'sections'])]
class ClassOption
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Schema\Items(ref: IdName::class)]
    public array $sections;
}
