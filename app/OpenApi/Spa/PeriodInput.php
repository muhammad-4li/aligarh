<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'PeriodInput', required: ['class_id', 'section_id', 'subject_id', 'day', 'from_time', 'to_time'])]
class PeriodInput
{
    #[OA\Property]
    public int $class_id;

    #[OA\Property]
    public int $section_id;

    #[OA\Schema(description: 'One of the subjects of the class')]
    public int $subject_id;

    #[OA\Property]
    public ?int $teacher_id;

    #[OA\Schema(enum: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'])]
    public string $day;

    #[OA\Schema(type: 'string', example: '08:00')]
    public string $from_time;

    #[OA\Schema(type: 'string', example: '08:40')]
    public string $to_time;
}
