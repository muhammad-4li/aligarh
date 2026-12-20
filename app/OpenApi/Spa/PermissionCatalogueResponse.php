<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'PermissionCatalogueResponse', required: ['data'])]
class PermissionCatalogueResponse
{
    #[OA\Schema\Items(ref: PermissionGroup::class)]
    public array $data;
}
