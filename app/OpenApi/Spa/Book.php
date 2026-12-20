<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `qty` = copies in the library; `rate` = the price of one copy. */
#[OA\Schema(component: 'Book', required: ['id', 'title', 'author', 'edition', 'publisher', 'description', 'qty', 'rate'])]
class Book
{
    #[OA\Property]
    public int $id;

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
    public ?int $qty;

    #[OA\Schema(type: 'string', nullable: true, example: '850.00')]
    public ?string $rate;
}
