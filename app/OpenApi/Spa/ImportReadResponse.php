<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ImportReadResponse', required: ['data'])]
class ImportReadResponse
{
    #[OA\Property]
    public ImportRead $data;
}
