<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'CopyTimetableInput', required: ['from_section_id', 'to_section_id'])]
class CopyTimetableInput
{
    #[OA\Property]
    public int $from_section_id;

    #[OA\Property]
    public int $to_section_id;
}
