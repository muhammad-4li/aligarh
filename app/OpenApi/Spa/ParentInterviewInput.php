<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'ParentInterviewInput', required: ['boys', 'girls'])]
class ParentInterviewInput
{
    #[OA\Schema(enum: ['Matric', 'Inter', 'Graduate', 'Master', 'Others'])]
    public ?string $father_qualification;

    #[OA\Schema(enum: ['Matric', 'Inter', 'Graduate', 'Master', 'Others'])]
    public ?string $mother_qualification;

    #[OA\Property]
    public ?string $father_occupation;

    #[OA\Property]
    public ?string $mother_occupation;

    #[OA\Property]
    public ?string $other_job_father;

    #[OA\Property]
    public ?string $other_job_mother;

    #[OA\Schema(description: 'Whole rupees')]
    public ?int $monthly_income;

    #[OA\Schema(enum: ['Single', 'Join'])]
    public ?string $family_structure;

    #[OA\Schema(enum: ['Living Together', 'Separate', 'Divorced', 'Widow'])]
    public ?string $parents_living;

    #[OA\Schema(description: 'Number of sons in the family')]
    public int $boys;

    #[OA\Schema(description: 'Number of daughters in the family')]
    public int $girls;

    #[OA\Schema\Items(ref: InterviewAnswer::class)]
    public array $questions;

    #[OA\Schema\Items(ref: InterviewAnswer::class)]
    public array $questions_montessori;

    #[OA\Property]
    public ?string $remarks;
}
