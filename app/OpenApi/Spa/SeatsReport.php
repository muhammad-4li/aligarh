<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SeatsReport', required: ['session', 'rows'])]
class SeatsReport
{
    #[OA\Property]
    public SeatsSession $session;

    #[OA\Schema\Items(ref: SeatsRow::class)]
    public array $rows;
}
