<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `from_time` and `to_time` are 24-hour HH:MM (null if an old entry cannot be read). `class` and `section` come with a teacher's week and after saving. */
#[OA\Schema(component: 'Period', required: ['id', 'day', 'from_time', 'to_time', 'subject', 'teacher'])]
class Period
{
    #[OA\Property]
    public int $id;

    #[OA\Schema(enum: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'])]
    public string $day;

    #[OA\Schema(type: 'string', pattern: '^\\d{2}:\\d{2}$', example: '08:00', nullable: true)]
    public ?string $from_time;

    #[OA\Schema(type: 'string', pattern: '^\\d{2}:\\d{2}$', example: '08:00', nullable: true)]
    public ?string $to_time;

    #[OA\Property]
    public IdName $subject;

    #[OA\Property]
    public ?IdName $teacher;

    #[OA\Property]
    public ?IdName $class;

    #[OA\Property]
    public ?IdName $section;
}
