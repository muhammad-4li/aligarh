<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'CertificateTemplatesResponse', required: ['data'])]
class CertificateTemplatesResponse
{
    #[OA\Schema\Items(ref: CertificateTemplate::class)]
    public array $data;
}
