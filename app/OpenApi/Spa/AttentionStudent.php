<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'AttentionStudent', required: ['id', 'name', 'gr_no', 'photo_url', 'class', 'score', 'band', 'attendance', 'level', 'reasons', 'suggestion'])]
class AttentionStudent
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?string $gr_no;

    #[OA\Property]
    public ?string $photo_url;

    #[OA\Schema(description: 'Class and section')]
    public string $class;

    #[OA\Property]
    public ?int $score;

    #[OA\Schema(enum: ['excellent', 'good', 'satisfactory', 'needs_support', null])]
    public ?string $band;

    #[OA\Property]
    public ?float $attendance;

    #[OA\Schema(enum: ['urgent', 'watch'])]
    public string $level;

    #[OA\Schema\Items(ref: PerformanceRemark::class)]
    public array $reasons;

    #[OA\Property]
    public ?string $suggestion;
}
