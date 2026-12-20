<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `class_id` (and optionally `section_id`) for students only. */
#[OA\Schema(component: 'AttendanceSaveInput', required: ['date', 'records'])]
class AttendanceSaveInput
{
    #[OA\Schema(format: 'date')]
    public string $date;

    #[OA\Property]
    public ?int $class_id;

    #[OA\Property]
    public ?int $section_id;

    #[OA\Schema\Items(ref: AttendanceMark::class)]
    public array $records;
}
