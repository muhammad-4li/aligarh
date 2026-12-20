<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AdmissionInfoResponse', required: ['data'])]
class AdmissionInfoResponse
{
    #[OA\Property]
    public AdmissionInfo $data;
}
