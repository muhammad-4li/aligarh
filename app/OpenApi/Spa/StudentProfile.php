<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** A student's profile. Dates are YYYY-MM-DD; `fees` is left out for users who cannot see fees. */
#[OA\Schema(component: 'StudentProfile', required: ['id', 'name', 'gr_no', 'active', 'guardian', 'certificates'])]
class StudentProfile
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?string $father_name;

    #[OA\Property]
    public string $gr_no;

    #[OA\Property]
    public ?string $gender;

    #[OA\Property]
    public ?string $religion;

    #[OA\Property]
    public ?string $phone;

    #[OA\Property]
    public ?string $email;

    #[OA\Property]
    public ?string $address;

    #[OA\Schema(format: 'date')]
    public ?string $date_of_birth;

    #[OA\Schema(example: 'Monday 5th of May 2014')]
    public ?string $date_of_birth_in_words;

    #[OA\Property]
    public ?string $place_of_birth;

    #[OA\Schema(format: 'date')]
    public ?string $date_of_admission;

    #[OA\Schema(format: 'date')]
    public ?string $date_of_enrolled;

    #[OA\Property]
    public ?string $receipt_no;

    #[OA\Property]
    public ?string $last_school;

    #[OA\Property]
    public ?string $seeking_class;

    #[OA\Schema(ref: IdName::class)]
    public ?IdName $class;

    #[OA\Schema(ref: IdName::class)]
    public ?IdName $section;

    #[OA\Property]
    public bool $active;

    #[OA\Schema(format: 'date')]
    public ?string $date_of_leaving;

    #[OA\Property]
    public ?string $cause_of_leaving;

    #[OA\Schema(format: 'uri')]
    public ?string $photo_url;

    #[OA\Schema(type: ['object', 'null'], properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer')),
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
        new OA\Property(property: 'relation', schema: new OA\Schema(type: ['string', 'null'])),
        new OA\Property(property: 'phone', schema: new OA\Schema(type: ['string', 'null'])),
        new OA\Property(property: 'email', schema: new OA\Schema(type: ['string', 'null'])),
        new OA\Property(property: 'profession', schema: new OA\Schema(type: ['string', 'null'])),
        new OA\Property(property: 'siblings', schema: new OA\Schema(type: 'array', items: new OA\Schema(type: 'object', properties: [
            new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer')),
            new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
            new OA\Property(property: 'gr_no', schema: new OA\Schema(type: 'string')),
            new OA\Property(property: 'class', schema: new OA\Schema(type: ['string', 'null'])),
            new OA\Property(property: 'active', schema: new OA\Schema(type: 'boolean')),
        ]))),
    ])]
    public ?object $guardian;

    #[OA\Schema\Items(ref: IdTitle::class)]
    public array $certificates;

    #[OA\Property]
    public bool $has_parent_interview;

    #[OA\Schema(type: 'object', properties: [
        new OA\Property(property: 'tuition_fee', schema: new OA\Schema(ref: Money::class)),
        new OA\Property(property: 'discount', schema: new OA\Schema(ref: Money::class)),
        new OA\Property(property: 'monthly_fee', schema: new OA\Schema(ref: Money::class)),
        new OA\Property(property: 'late_fee', schema: new OA\Schema(ref: Money::class)),
        new OA\Property(property: 'additional', schema: new OA\Schema(type: 'array', items: new OA\Schema(type: 'object', properties: [
            new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
            new OA\Property(property: 'amount', schema: new OA\Schema(ref: Money::class)),
            new OA\Property(property: 'one_time', schema: new OA\Schema(type: 'boolean')),
            new OA\Property(property: 'active', schema: new OA\Schema(type: 'boolean')),
        ]))),
    ])]
    public ?object $fees;
}
