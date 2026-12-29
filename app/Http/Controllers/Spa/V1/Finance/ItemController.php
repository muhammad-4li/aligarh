<?php

namespace App\Http\Controllers\Spa\V1\Finance;

use App\Http\Controllers\Controller;
use App\Model\Item;
use App\OpenApi\Spa\ItemInput;
use App\OpenApi\Spa\ItemListResponse;
use App\OpenApi\Spa\ItemResponse;
use App\Support\ListQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Spec as OA;

/**
 * Things the school keeps in stock. Vouchers add to the quantity; the quantity can also be corrected by
 * hand, as on the classic screen. An item is low when its quantity is at or below its reorder level.
 */
class ItemController extends Controller
{
    /** Also used by the import. */
    public const RULES = [
        'name' => ['required', 'string', 'max:255'],
        'category' => ['required', 'string', 'max:255'],
        'qty' => ['nullable', 'integer', 'min:0', 'max:2000000000'],
        'location' => ['nullable', 'string', 'max:64'],
        'reorder_level' => ['nullable', 'integer', 'min:0', 'max:2000000000'],
    ];

    public const MESSAGES = ['category.required' => 'Enter a category, e.g. Stationery.'];

    use PagedJson;

    #[OA\Operation\Get(path: '/items', operationId: 'listItems', summary: 'Stock items by name', tags: ['Finance'])]
    #[OA\Parameter\Query(name: 'search', description: 'Name, category or place', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'sort', schema: new OA\Schema(type: 'string', enum: ['name', '-name', 'qty', '-qty']))]
    #[OA\Parameter\Query(name: 'filter[category]', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'filter[low]', description: '1 for items at or below their reorder level', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'filter[stock]', description: 'low: at or below the reorder level; out: none left', schema: new OA\Schema(type: 'string', enum: ['low', 'out']))]
    #[OA\Parameter\Query(name: 'filter[location]', description: 'One of `locations` in the answer', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'per_page', schema: new OA\Schema(type: 'integer', maximum: 100))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(ItemListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): JsonResponse
    {
        $query = Item::query();
        $filters = ListQuery::filters($request);
        // filter[low]=1 is the older name of filter[stock]=low.
        match (($filters['low'] ?? '') !== '' ? 'low' : ($filters['stock'] ?? '')) {
            'low' => $query->whereNotNull('qty_level')->whereRaw('COALESCE(qty, 0) <= qty_level'),
            'out' => $query->whereRaw('COALESCE(qty, 0) <= 0'),
            default => null,
        };
        ListQuery::applyChoice($query, 'location', $filters['location'] ?? null);
        $page = ListQuery::for($request)->searchable('name', 'category', 'location')
            ->sortable(['name' => 'name', 'qty' => 'qty'])->filterable(['category' => 'category'])->defaultSort('name')
            ->paginate($query);

        return $this->pageJson($page, fn (Item $item) => $this->toApi($item), [
            'categories' => Item::query()->distinct()->orderBy('category')->pluck('category')->filter()->values(),
            'locations' => ListQuery::choices(Item::query(), 'location'),
        ]);
    }

    #[OA\Operation\Post(path: '/items', operationId: 'addItem', summary: 'Add a stock item', tags: ['Finance'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(ItemInput::class))]
    #[OA\Response(response: 201, description: 'Saved', content: new OA\Schema\Ref(ItemResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $item = new Item();
        $item->forceFill($this->validated($request) + ['created_by' => $request->user()->id])->save();

        return response()->json(['data' => $this->toApi($item)], 201);
    }

    #[OA\Operation\Put(path: '/items/{id}', operationId: 'updateItem', summary: 'Change a stock item', tags: ['Finance'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(ItemInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(ItemResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, int $id): JsonResponse
    {
        $item = Item::query()->findOrFail($id);
        $item->forceFill($this->validated($request) + ['updated_by' => $request->user()->id])->save();

        return response()->json(['data' => $this->toApi($item)]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate(self::RULES, self::MESSAGES);

        return ['name' => $data['name'], 'category' => $data['category'], 'qty' => $data['qty'] ?? null, 'location' => $data['location'] ?? null, 'qty_level' => $data['reorder_level'] ?? null];
    }

    private function toApi(Item $item): array
    {
        $qty = $item->qty === null ? null : (int) $item->qty;
        $level = $item->qty_level === null ? null : (int) $item->qty_level;

        return [
            'id' => $item->id,
            'name' => $item->name,
            'category' => $item->category,
            'qty' => $qty,
            'location' => $item->location,
            'reorder_level' => $level,
            'low' => $level !== null && ($qty ?? 0) <= $level,
        ];
    }
}
