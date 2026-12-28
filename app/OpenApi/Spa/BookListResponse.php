<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `copies` = copies of every book together. `authors` and `publishers` list those in use, for the filters. */
#[OA\Schema(component: 'BookListResponse', required: ['data', 'meta', 'copies', 'authors', 'publishers'])]
class BookListResponse
{
    #[OA\Schema\Items(ref: Book::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;

    #[OA\Property]
    public int $copies;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $authors;

    #[OA\Schema(type: 'array', items: new OA\Schema(type: 'string'))]
    public array $publishers;
}
