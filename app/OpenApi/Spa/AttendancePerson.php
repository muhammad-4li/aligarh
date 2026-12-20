<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `status` is null when not marked yet. `leave` is the leave they have on that day, if any. */
#[OA\Schema(component: 'AttendancePerson', required: ['id', 'name', 'detail', 'photo_url', 'status', 'leave'])]
class AttendancePerson
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Schema(description: 'GR number, subject or job')]
    public ?string $detail;

    #[OA\Property]
    public ?string $photo_url;

    #[OA\Schema(enum: ['present', 'absent', 'leave'], nullable: true)]
    public ?string $status;

    #[OA\Property]
    public ?AttendanceLeaveRef $leave;
}
