<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ImportSetup', required: ['columns', 'most_rows', 'recent'])]
class ImportSetup
{
    #[OA\Schema\Items(ref: ImportColumn::class)]
    public array $columns;

    #[OA\Property]
    public int $most_rows;

    #[OA\Schema\Items(ref: ImportRunInfo::class)]
    public array $recent;
}
