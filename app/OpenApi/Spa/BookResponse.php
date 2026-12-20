<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'BookResponse', required: ['data'])]
class BookResponse
{
    #[OA\Property]
    public Book $data;
}
