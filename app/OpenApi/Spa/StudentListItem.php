<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StudentListItem', required: ['id', 'name', 'gr_no', 'class', 'section', 'guardian', 'active', 'photo_url'])]
class StudentListItem
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?string $father_name;

    #[OA\Schema(example: 'C1Class 1 A-101')]
    public string $gr_no;

    #[OA\Property]
    public ?string $gender;

    #[OA\Property]
    public ?string $phone;

    /** Class in the session being viewed. */
    #[OA\Schema(ref: IdName::class)]
    public ?IdName $class;

    /** Section, when the session class is the current class. */
    #[OA\Schema(ref: IdName::class)]
    public ?IdName $section;

    #[OA\Schema(ref: IdName::class)]
    public ?IdName $guardian;

    #[OA\Schema(format: 'date')]
    public ?string $date_of_admission;

    #[OA\Property]
    public bool $active;

    #[OA\Schema(format: 'uri')]
    public ?string $photo_url;

    /** Only for users who can see fees. */
    #[OA\Schema(ref: Money::class)]
    public ?string $monthly_fee;

    /** From the latest invoice. Only for users who can see fees. */
    #[OA\Schema(enum: ['paid', 'unpaid', 'none'])]
    public ?string $fee_status;
}
