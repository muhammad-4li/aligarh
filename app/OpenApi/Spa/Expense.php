<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'Expense', required: ['id', 'type', 'description', 'amount', 'date'])]
class Expense
{
    #[OA\Property]
    public int $id;

    #[OA\Schema(type: 'string', enum: ['Salary', 'Bills', 'Maintenance', 'Others'])]
    public string $type;

    #[OA\Property]
    public ?string $description;

    #[OA\Schema(type: 'string', example: '2500.00')]
    public string $amount;

    #[OA\Schema(type: 'string', format: 'date')]
    public string $date;
}
