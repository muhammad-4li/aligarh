<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SeatsSession', required: ['id', 'title'])]
class SeatsSession
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $title;
}
