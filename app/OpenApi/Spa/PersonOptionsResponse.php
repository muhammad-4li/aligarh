<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'PersonOptionsResponse', required: ['data'])]
class PersonOptionsResponse
{
    #[OA\Schema\Items(ref: PersonOption::class)]
    public array $data;
}
