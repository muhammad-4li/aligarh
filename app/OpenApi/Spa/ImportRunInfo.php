<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** A file imported before; `undone_at` when it was taken back. */
#[OA\Schema(component: 'ImportRunInfo', required: ['id', 'file_name', 'rows', 'by', 'at', 'undone_at'])]
class ImportRunInfo
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public ?string $file_name;

    #[OA\Property]
    public int $rows;

    #[OA\Property]
    public ?string $by;

    #[OA\Schema(type: 'string', format: 'date-time')]
    public ?string $at;

    #[OA\Schema(type: 'string', format: 'date-time')]
    public ?string $undone_at;
}
