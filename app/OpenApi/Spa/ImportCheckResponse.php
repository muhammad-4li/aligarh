<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ImportCheckResponse', required: ['data'])]
class ImportCheckResponse
{
    #[OA\Property]
    public ImportCheckResult $data;
}
