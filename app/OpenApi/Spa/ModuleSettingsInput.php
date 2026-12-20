<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ModuleSettingsInput', required: ['permissions'])]
class ModuleSettingsInput
{
    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $permissions;
}
