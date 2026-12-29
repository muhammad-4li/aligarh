<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ImportRunResponse', required: ['data'])]
class ImportRunResponse
{
    #[OA\Property]
    public ImportRunInfo $data;
}
