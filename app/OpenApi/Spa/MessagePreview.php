<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `without_contact` = people left out because neither a phone nor an email is saved. */
#[OA\Schema(component: 'MessagePreview', required: ['recipients', 'without_contact', 'sample'])]
class MessagePreview
{
    #[OA\Property]
    public int $recipients;

    #[OA\Property]
    public int $without_contact;

    #[OA\Property]
    public ?MessageSample $sample;
}
