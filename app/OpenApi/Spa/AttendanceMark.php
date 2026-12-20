<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** null removes the mark; "leave" needs a leave on that day. */
#[OA\Schema(component: 'AttendanceMark', required: ['id', 'status'])]
class AttendanceMark
{
    #[OA\Property]
    public int $id;

    #[OA\Schema(enum: ['present', 'absent', 'leave'], nullable: true)]
    public ?string $status;
}
