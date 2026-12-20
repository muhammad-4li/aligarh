<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

#[OA\Schema(component: 'Notice', required: ['id', 'title', 'notice', 'till_date'])]
class Notice
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $title;

    #[OA\Property]
    public ?string $notice;

    /** Shown until this day. */
    #[OA\Schema(format: 'date')]
    public string $till_date;
}
