<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** Set by the system owner; read only here. */
#[OA\Schema(component: 'PlanSettings', required: ['student_capacity', 'validity', 'available_sms', 'sms_validity'])]
class PlanSettings
{
    #[OA\Property]
    public ?int $student_capacity;

    #[OA\Property]
    public ?string $validity;

    #[OA\Property]
    public ?int $available_sms;

    #[OA\Property]
    public ?string $sms_validity;
}
