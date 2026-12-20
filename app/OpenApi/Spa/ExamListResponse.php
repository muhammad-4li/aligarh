<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `kinds` are the exam kinds the school uses. */
#[OA\Schema(component: 'ExamListResponse', required: ['data', 'kinds'])]
class ExamListResponse
{
    #[OA\Schema\Items(ref: Exam::class)]
    public array $data;

    #[OA\Schema\Items(ref: IdName::class)]
    public array $kinds;
}
