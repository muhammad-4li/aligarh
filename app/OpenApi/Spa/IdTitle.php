<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'IdTitle', required: ['id', 'title'])]
class IdTitle
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $title;
}
