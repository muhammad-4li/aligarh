<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** A short reference to another record. */
#[OA\Schema(component: 'IdName', required: ['id', 'name'])]
class IdName
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;
}
