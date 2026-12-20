<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ExpenseSummaryResponse', required: ['data'])]
class ExpenseSummaryResponse
{
    #[OA\Property]
    public ExpenseSummary $data;
}
