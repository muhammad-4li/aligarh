<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** The leave someone has on the day. */
#[OA\Schema(component: 'AttendanceLeaveRef', required: ['id', 'from_date', 'to_date', 'remarks'])]
class AttendanceLeaveRef
{
    #[OA\Property]
    public int $id;

    #[OA\Schema(format: 'date')]
    public string $from_date;

    #[OA\Schema(format: 'date')]
    public string $to_date;

    #[OA\Property]
    public ?string $remarks;
}
