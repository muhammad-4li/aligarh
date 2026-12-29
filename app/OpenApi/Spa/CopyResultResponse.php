<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'CopyResultResponse', required: ['data'])]
class CopyResultResponse
{
    #[OA\Property]
    public CopyResult $data;
}
