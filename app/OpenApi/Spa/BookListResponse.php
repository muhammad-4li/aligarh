<?php

namespace App\OpenApi\Spa;

use OpenApi\Spec as OA;

/** `copies` = copies of every book together. */
#[OA\Schema(component: 'BookListResponse', required: ['data', 'meta', 'copies'])]
class BookListResponse
{
    #[OA\Schema\Items(ref: Book::class)]
    public array $data;

    #[OA\Property]
    public PaginationMeta $meta;

    #[OA\Property]
    public int $copies;
}
