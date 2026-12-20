<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'CertificateResponse', required: ['data'])]
class CertificateResponse
{
    #[OA\Property]
    public Certificate $data;
}
