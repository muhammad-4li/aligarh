<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'IdNameListResponse', required: ['data'])]
class IdNameListResponse
{
    #[OA\Schema\Items(ref: IdName::class)]
    public array $data;
}
