<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `student` is set once the child is admitted from this enquiry. */
#[OA\Schema(component: 'Enquiry', required: ['id', 'name', 'father_name', 'gender', 'class', 'phone', 'email', 'date_of_visiting', 'date_of_birth', 'place_of_birth', 'religion', 'address', 'last_school', 'seeking_class', 'remarks', 'student'])]
class Enquiry
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public string $father_name;

    #[OA\Property]
    public string $gender;

    #[OA\Property]
    public ?IdName $class;

    #[OA\Property]
    public ?string $phone;

    #[OA\Property]
    public ?string $email;

    #[OA\Schema(format: 'date')]
    public ?string $date_of_visiting;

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

    #[OA\Property]
    public ?string $seeking_class;

    #[OA\Property]
    public ?string $remarks;

    #[OA\Property]
    public ?IdName $student;
}
