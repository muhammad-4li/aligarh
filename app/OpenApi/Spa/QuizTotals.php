<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'QuizTotals', required: ['taken', 'missed'])]
class QuizTotals
{
    #[OA\Property]
    public int $taken;

    #[OA\Property]
    public int $missed;
}
