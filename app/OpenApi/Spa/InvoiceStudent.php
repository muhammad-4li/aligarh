<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `class` is the class the student is in now. */
#[OA\Schema(component: 'InvoiceStudent', required: ['id', 'name', 'gr_no', 'class'])]
class InvoiceStudent
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?string $gr_no;

    #[OA\Property]
    public ?IdName $class;
}
