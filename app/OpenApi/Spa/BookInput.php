<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `rate` in whole rupees. */
#[OA\Schema(component: 'BookInput', required: ['title', 'qty'])]
class BookInput
{
    #[OA\Property]
    public string $title;

    #[OA\Property]
    public ?string $author;

    #[OA\Property]
    public ?string $edition;

    #[OA\Property]
    public ?string $publisher;

    #[OA\Property]
    public ?string $description;

    #[OA\Property]
    public int $qty;

    #[OA\Property]
    public ?int $rate;
}
