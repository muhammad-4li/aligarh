<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SchoolSettingsResponse', required: ['data'])]
class SchoolSettingsResponse
{
    #[OA\Property]
    public SchoolSettings $data;
}
