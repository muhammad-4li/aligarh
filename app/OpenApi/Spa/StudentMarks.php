<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `marks` follows the order of `parts`; null when the student has no marks yet. */
#[OA\Schema(component: 'StudentMarks', required: ['id', 'name', 'gr_no', 'marks', 'total'])]
class StudentMarks
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $name;

    #[OA\Property]
    public ?string $gr_no;

    #[OA\Schema(type: 'array', nullable: true, items: new OA\Schema\Ref(PartMark::class))]
    public ?array $marks;

    #[OA\Schema(type: 'number', nullable: true)]
    public ?float $total;
}
