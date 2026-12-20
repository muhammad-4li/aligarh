<?php

namespace App\Http\Controllers\Spa\V1\Finance;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

/** A page of rows with the usual `meta` block, rows shaped by $row. */
trait PagedJson
{
    protected function pageJson(LengthAwarePaginator $page, callable $row, array $extra = []): JsonResponse
    {
        return response()->json([
            'data' => collect($page->items())->map($row)->values(),
            'meta' => [
                'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(),
                'total' => $page->total(), 'from' => $page->firstItem(), 'to' => $page->lastItem(), 'path' => $page->path(),
            ],
        ] + $extra);
    }
}
