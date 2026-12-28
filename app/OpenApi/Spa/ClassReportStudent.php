<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ClassReportStudent', required: ['id', 'name', 'gr_no', 'photo_url', 'class', 'score', 'band', 'parts', 'subjects'])]
class ClassReportStudent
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
    public PerformanceParts $parts;

    #[OA\Schema\Items(ref: SubjectScore::class)]
    public array $subjects;
}
