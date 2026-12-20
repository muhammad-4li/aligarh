<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StudentInvoicesResponse', required: ['data'])]
class StudentInvoicesResponse
{
    #[OA\Schema\Items(ref: StudentInvoice::class)]
    public array $data;
}
