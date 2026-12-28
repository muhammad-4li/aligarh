<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'StaffAppraisalComment', required: ['date', 'text'])]
class StaffAppraisalComment
{
    #[OA\Schema(format: 'date')]
    public string $date;

    #[OA\Property]
    public string $text;
}
