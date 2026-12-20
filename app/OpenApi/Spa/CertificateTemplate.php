<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'CertificateTemplate', required: ['key', 'title', 'html'])]
class CertificateTemplate
{
    #[OA\Schema(example: 'transfer_certificate')]
    public string $key;

    #[OA\Schema(example: 'Transfer certificate')]
    public string $title;

    #[OA\Schema(description: 'Filled in with the student\'s details')]
    public string $html;
}
