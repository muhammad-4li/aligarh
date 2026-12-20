<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'CertificateInput', required: ['title', 'html'])]
class CertificateInput
{
    #[OA\Schema(maxLength: 255)]
    public string $title;

    #[OA\Schema(description: 'Formatted HTML; it is cleaned before saving')]
    public string $html;
}
