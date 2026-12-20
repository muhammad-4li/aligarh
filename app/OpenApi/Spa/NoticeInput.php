<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `till_date` is the last day it shows; today or later. */
#[OA\Schema(component: 'NoticeInput', required: ['title', 'notice', 'till_date'])]
class NoticeInput
{
    #[OA\Property]
    public string $title;

    #[OA\Property]
    public string $notice;

    #[OA\Schema(type: 'string', format: 'date')]
    public string $till_date;
}
