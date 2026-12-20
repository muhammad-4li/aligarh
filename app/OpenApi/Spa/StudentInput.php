<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/**
 * A student's details. Admitting needs gr_number and the fee fields; editing needs gr_no (the full GR
 * number) and ignores the fee fields.
 */
#[OA\Schema(component: 'StudentInput', required: ['name', 'father_name', 'gender', 'date_of_birth', 'guardian_id', 'guardian_relation', 'class_id', 'section_id', 'date_of_admission', 'date_of_enrolled'])]
class StudentInput
{
    #[OA\Schema(maxLength: 256)]
    public string $name;

    #[OA\Property]
    public string $father_name;

    #[OA\Schema(enum: ['Male', 'Female'])]
    public string $gender;

    #[OA\Schema(format: 'date')]
    public string $date_of_birth;

    #[OA\Property]
    public ?string $place_of_birth;

    #[OA\Property]
    public ?string $religion;

    #[OA\Property]
    public ?string $phone;

    #[OA\Property]
    public ?string $email;

    #[OA\Property]
    public ?string $address;

    #[OA\Property]
    public int $guardian_id;

    #[OA\Schema(example: 'Father')]
    public string $guardian_relation;

    #[OA\Property]
    public int $class_id;

    #[OA\Property]
    public int $section_id;

    #[OA\Schema(description: 'Admitting only: the number typed after the class prefix and section', pattern: '^[A-Za-z0-9]+$', example: '15')]
    public ?string $gr_number;

    #[OA\Schema(description: 'Editing only: the full GR number')]
    public ?string $gr_no;

    #[OA\Schema(format: 'date')]
    public string $date_of_admission;

    #[OA\Schema(format: 'date')]
    public string $date_of_enrolled;

    #[OA\Schema(maxLength: 11)]
    public ?string $receipt_no;

    #[OA\Property]
    public ?string $last_school;

    #[OA\Schema(maxLength: 32)]
    public ?string $seeking_class;

    #[OA\Schema(description: 'Admitting only, whole rupees', minimum: 0)]
    public ?int $tuition_fee;

    #[OA\Schema(description: 'Admitting only, whole rupees', minimum: 0)]
    public ?int $late_fee;

    #[OA\Schema(description: 'Admitting only, whole rupees', minimum: 0)]
    public ?int $discount;

    #[OA\Schema(description: 'Admitting only: the admission enquiry this admission comes from')]
    public ?int $enquiry_id;

    #[OA\Schema\Items(ref: AdditionalFeeInput::class)]
    public array $additional_fees;
}
