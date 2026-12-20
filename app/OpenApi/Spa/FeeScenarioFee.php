<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'FeeScenarioFee', required: ['name', 'amount', 'one_time', 'active'])]
class FeeScenarioFee
{
    #[OA\Schema(type: 'string', example: 'Transport')]
    public string $name;

    #[OA\Schema(type: 'integer', description: 'Whole rupees')]
    public int $amount;

    #[OA\Schema(type: 'boolean', description: 'Charged on the first invoice only')]
    public bool $one_time;

    #[OA\Schema(type: 'boolean', description: 'Off fees are kept but not charged')]
    public bool $active;
}
