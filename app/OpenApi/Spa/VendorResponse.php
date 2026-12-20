<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'VendorResponse', required: ['data'])]
class VendorResponse
{
    #[OA\Property]
    public Vendor $data;
}
