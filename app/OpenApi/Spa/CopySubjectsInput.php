<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'CopySubjectsInput', required: ['from_class_id', 'to_class_id', 'subject_ids', 'teachers'])]
class CopySubjectsInput
{
    #[OA\Property]
    public int $from_class_id;

    #[OA\Property]
    public int $to_class_id;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'integer'))]
    public array $subject_ids;

    #[OA\Property]
    public bool $teachers;
}
