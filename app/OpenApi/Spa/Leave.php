<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `days` counts every day from the first to the last, weekends included. */
#[OA\Schema(component: 'Leave', required: ['id', 'type', 'person', 'from_date', 'to_date', 'days', 'remarks'])]
class Leave
{
    #[OA\Property]
    public int $id;

    #[OA\Schema(enum: ['student', 'teacher', 'employee'])]
    public string $type;

    #[OA\Property]
    public PersonOption $person;

    #[OA\Schema(format: 'date')]
    public string $from_date;

    #[OA\Schema(format: 'date')]
    public string $to_date;

    #[OA\Property]
    public int $days;

    #[OA\Property]
    public ?string $remarks;
}
