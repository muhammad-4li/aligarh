<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'EnquiryInput', required: ['name', 'father_name', 'gender', 'class_id', 'phone', 'date_of_visiting'])]
class EnquiryInput
{
    #[OA\Schema(maxLength: 255)]
    public string $name;

    #[OA\Property]
    public string $father_name;

    #[OA\Schema(enum: ['Male', 'Female'])]
    public string $gender;

    #[OA\Schema(description: 'The class they want')]
    public int $class_id;

    #[OA\Property]
    public string $phone;

    #[OA\Schema(format: 'email')]
    public ?string $email;

    #[OA\Schema(format: 'date')]
    public string $date_of_visiting;

    #[OA\Schema(format: 'date')]
    public ?string $date_of_birth;

    #[OA\Property]
    public ?string $place_of_birth;

    #[OA\Property]
    public ?string $religion;

    #[OA\Property]
    public ?string $address;

    #[OA\Property]
    public ?string $last_school;

    #[OA\Schema(maxLength: 32)]
    public ?string $seeking_class;

    #[OA\Schema(maxLength: 1000)]
    public ?string $remarks;
}
