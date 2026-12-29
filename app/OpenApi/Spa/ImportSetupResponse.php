<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ImportSetupResponse', required: ['data'])]
class ImportSetupResponse
{
    #[OA\Property]
    public ImportSetup $data;
}
