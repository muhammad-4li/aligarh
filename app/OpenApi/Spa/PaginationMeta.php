<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Laravel's paging details, sent with every list. */
#[OA\Schema(component: 'PaginationMeta', required: ['current_page', 'last_page', 'per_page', 'total'])]
class PaginationMeta
{
    #[OA\Property]
    public int $current_page;

    #[OA\Property]
    public ?int $from;

    #[OA\Property]
    public int $last_page;

    #[OA\Property]
    public int $per_page;

    #[OA\Property]
    public ?int $to;

    #[OA\Property]
    public int $total;

    #[OA\Property]
    public string $path;
}
