<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `type` and `person_id` are fixed once the leave is added. */
#[OA\Schema(component: 'LeaveInput', required: ['type', 'person_id', 'from_date', 'to_date', 'remarks'])]
class LeaveInput
{
    #[OA\Schema(enum: ['student', 'teacher', 'employee'])]
    public string $type;

    #[OA\Property]
    public int $person_id;

    #[OA\Schema(format: 'date')]
    public string $from_date;

    #[OA\Schema(format: 'date')]
    public string $to_date;

    #[OA\Schema(maxLength: 2000)]
    public string $remarks;
}
