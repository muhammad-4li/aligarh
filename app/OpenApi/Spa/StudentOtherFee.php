<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StudentOtherFee', required: ['id', 'name', 'amount', 'one_time', 'active'])]
class StudentOtherFee
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Schema(type: 'string', example: '3000.00')]
    public string $amount;

    #[OA\Property]
    public bool $one_time;

    #[OA\Property]
    public bool $active;
}
