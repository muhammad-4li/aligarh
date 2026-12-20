<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `running` is true until the end of `till_date`. */
#[OA\Schema(component: 'Notice', required: ['id', 'title', 'notice', 'till_date', 'running', 'posted_on', 'posted_by'])]
class Notice
{
    #[OA\Property]
    public int $id;

    #[OA\Property]
    public string $title;

    #[OA\Property]
    public string $notice;

    #[OA\Schema(type: 'string', format: 'date')]
    public string $till_date;

    #[OA\Property]
    public bool $running;

    #[OA\Schema(type: 'string', format: 'date', nullable: true)]
    public ?string $posted_on;

    #[OA\Property]
    public ?string $posted_by;
}
