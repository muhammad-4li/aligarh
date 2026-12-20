<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ModuleSettingsResponse', required: ['data'])]
class ModuleSettingsResponse
{
    #[OA\Property]
    public ModuleSettings $data;
}
