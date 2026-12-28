<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** The days a report covers. */
#[OA\Schema(component: 'PerformancePeriod', required: ['session', 'from', 'to'])]
class PerformancePeriod
{
    #[OA\Property]
    public string $session;

    #[OA\Schema(format: 'date')]
    public string $from;

    #[OA\Schema(format: 'date')]
    public string $to;
}
