<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffOverviewLine', required: ['person', 'score', 'band', 'parts', 'absent', 'leave', 'periods', 'average', 'others', 'pass_rate'])]
class StaffOverviewLine
{
    #[OA\Property]
    public StaffPerson $person;

    #[OA\Property]
    public ?int $score;

    #[OA\Schema(enum: ['excellent', 'good', 'satisfactory', 'needs_support', null])]
    public ?string $band;

    #[OA\Property]
    public StaffParts $parts;

    #[OA\Property]
    public ?int $absent;

    #[OA\Property]
    public ?int $leave;

    #[OA\Property]
    public ?int $periods;

    #[OA\Property]
    public ?float $average;

    #[OA\Property]
    public ?float $others;

    #[OA\Property]
    public ?float $pass_rate;
}
