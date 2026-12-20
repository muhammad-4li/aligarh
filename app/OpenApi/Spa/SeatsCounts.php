<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `before` = admitted before the session and still studying; `admitted` = admitted during it; `left` = left during it; `now` = studying now. */
#[OA\Schema(component: 'SeatsCounts', required: ['before', 'admitted', 'left', 'now'])]
class SeatsCounts
{
    #[OA\Property]
    public int $before;

    #[OA\Property]
    public int $admitted;

    #[OA\Property]
    public int $left;

    #[OA\Property]
    public int $now;
}
