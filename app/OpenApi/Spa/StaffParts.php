<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Percentages, except `appraisal`. Null: no data. */
#[OA\Schema(component: 'StaffParts', required: ['appraisal', 'attendance', 'results', 'records'])]
class StaffParts
{
    #[OA\Schema(description: 'Average rating, 1 to 5')]
    public ?float $appraisal;

    #[OA\Property]
    public ?float $attendance;

    #[OA\Schema(description: 'Teachers only. 75 is level with the same classes in other subjects')]
    public ?float $results;

    #[OA\Schema(description: 'Teachers only')]
    public ?float $records;
}
