<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffPerformance', required: ['person', 'score', 'band', 'parts', 'attendance', 'appraisal', 'teaching', 'records', 'remarks'])]
class StaffPerformance
{
    #[OA\Property]
    public StaffPerson $person;

    #[OA\Schema(description: 'Null without an appraisal or results')]
    public ?int $score;

    #[OA\Schema(enum: ['excellent', 'good', 'satisfactory', 'needs_support', null])]
    public ?string $band;

    #[OA\Property]
    public StaffParts $parts;

    #[OA\Property]
    public ?StudentAttendanceTotals $attendance;

    #[OA\Property]
    public ?StaffAppraisalSummary $appraisal;

    #[OA\Property]
    public ?TeacherTeaching $teaching;

    #[OA\Property]
    public ?TeacherRecords $records;

    #[OA\Property]
    public PerformanceRemarks $remarks;
}
