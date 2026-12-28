<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** One changed cell: its text when the page was opened, and the new one. Empty means nothing entered. */
#[OA\Schema(component: 'GridChange', required: ['row', 'column', 'from', 'to'])]
class GridChange
{
    #[OA\Property]
    public int $row;

    #[OA\Property]
    public string $column;

    #[OA\Property(nullable: true)]
    public ?string $from;

    #[OA\Property(nullable: true)]
    public ?string $to;
}
