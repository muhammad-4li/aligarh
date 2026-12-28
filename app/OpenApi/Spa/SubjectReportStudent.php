<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'SubjectReportStudent', required: ['id', 'name', 'gr_no', 'photo_url', 'class', 'score', 'band', 'subject'])]
class SubjectReportStudent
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
    public SubjectPerformance $subject;
}
