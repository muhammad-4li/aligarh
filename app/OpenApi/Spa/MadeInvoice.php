<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'MadeInvoice', required: ['id', 'student', 'net'])]
class MadeInvoice
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public IdName $student;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $net;
}
