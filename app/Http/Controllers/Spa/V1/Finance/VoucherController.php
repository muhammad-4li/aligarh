<?php

namespace App\Http\Controllers\Spa\V1\Finance;

use App\Http\Controllers\Controller;
use App\Model\Item;
use App\Model\Voucher;
use App\Model\VoucherDetail;
use App\OpenApi\Spa\VoucherInput;
use App\OpenApi\Spa\VoucherListResponse;
use App\OpenApi\Spa\VoucherResponse;
use App\Support\ListQuery;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use OpenApi\Spec as OA;

/**
 * Purchase vouchers (D29): what was bought from a vendor, line by line. Saving a voucher adds each
 * line's quantity to the item's stock; changing it first takes the old lines back out, as the classic
 * screen does. The voucher total is worked out here as the sum of quantity × rate.
 */
class VoucherController extends Controller
{
    use PagedJson;

    #[OA\Operation\Get(path: '/vouchers', operationId: 'listVouchers', summary: 'Purchase vouchers, newest first', tags: ['Finance'])]
    #[OA\Parameter\Query(name: 'search', description: 'Voucher number or vendor name', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'sort', schema: new OA\Schema(type: 'string', enum: ['date', '-date', 'amount', '-amount']))]
    #[OA\Parameter\Query(name: 'filter[vendor_id]', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'filter[from]', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[to]', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[item_id]', description: 'Vouchers with this item on a line', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'filter[amount_from]', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'filter[amount_to]', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'per_page', schema: new OA\Schema(type: 'integer', maximum: 100))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(VoucherListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): JsonResponse
    {
        $query = Voucher::query()->leftJoin('vendors', 'vendors.id', '=', 'vouchers.vendor_id')
            ->select('vouchers.*', 'vendors.v_name as vendor_name')->withCount('Details');
        $filters = ListQuery::filters($request);
        if (ctype_digit($filters['item_id'] ?? '')) {
            $query->whereHas('Details', fn ($line) => $line->where('item_id', (int) $filters['item_id']));
        }
        ListQuery::applyNumbers($query, $filters, 'amount', 'vouchers.net_amount');
        $page = ListQuery::for($request)->searchable('vouchers.voucher_no', 'vendors.v_name')
            ->sortable(['date' => 'vouchers.voucher_date', 'amount' => 'vouchers.net_amount'])
            ->filterable(['vendor_id' => 'vouchers.vendor_id'])->datedBy('vouchers.voucher_date')->defaultSort('-date')
            ->paginate($query);

        return $this->pageJson($page, fn (Voucher $voucher) => $this->summary($voucher));
    }

    #[OA\Operation\Get(path: '/vouchers/{id}', operationId: 'showVoucher', summary: 'One voucher with its lines', tags: ['Finance'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(VoucherResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id): JsonResponse
    {
        $voucher = Voucher::query()->with(['Vendor', 'Details.Item'])->findOrFail($id);
        $voucher->vendor_name = $voucher->Vendor?->v_name;

        return response()->json(['data' => $this->summary($voucher) + [
            'lines' => $voucher->Details->map(fn (VoucherDetail $line) => [
                'item' => ['id' => (int) $line->item_id, 'name' => $line->Item?->name ?? 'Removed item'],
                'qty' => (int) $line->qty,
                'rate' => Money::toApi($line->rate),
                'amount' => Money::toApi((int) $line->qty * (int) $line->rate),
            ])->values(),
        ]]);
    }

    #[OA\Operation\Post(path: '/vouchers', operationId: 'addVoucher', summary: 'Record a purchase voucher', description: 'Each line adds its quantity to the item\'s stock.', tags: ['Finance'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(VoucherInput::class))]
    #[OA\Response(response: 201, description: 'Saved', content: new OA\Schema\Ref(VoucherResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $voucher = DB::transaction(function () use ($data, $request) {
            $voucher = new Voucher();
            $voucher->forceFill($this->attributes($data) + ['created_by' => $request->user()->id])->save();
            $this->saveLines($voucher, $data['lines']);

            return $voucher;
        });

        return $this->show($voucher->id)->setStatusCode(201);
    }

    #[OA\Operation\Put(path: '/vouchers/{id}', operationId: 'updateVoucher', summary: 'Change a purchase voucher', description: 'The old lines are taken out of stock and the new ones added.', tags: ['Finance'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(VoucherInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(VoucherResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, int $id): JsonResponse
    {
        $voucher = Voucher::query()->findOrFail($id);
        $data = $this->validated($request);
        DB::transaction(function () use ($voucher, $data, $request) {
            $voucher->forceFill($this->attributes($data) + ['updated_by' => $request->user()->id])->save();
            $this->saveLines($voucher, $data['lines']);
        });

        return $this->show($voucher->id);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'vendor_id' => ['required', 'integer', Rule::exists('vendors', 'id')],
            'voucher_no' => ['required', 'string', 'max:64'],
            'date' => ['required', 'date_format:Y-m-d'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.item_id' => ['required', 'integer', 'distinct', Rule::exists('items', 'id')],
            'lines.*.qty' => ['required', 'integer', 'min:1', 'max:1000000'],
            'lines.*.rate' => ['required', 'integer', 'min:0', 'max:100000000'],
        ], [
            'vendor_id.required' => 'Choose the vendor.',
            'lines.required' => 'Add at least one item.',
            'lines.*.item_id.distinct' => 'This item is on the voucher twice.',
            'lines.*.qty.min' => 'Enter how many.',
        ]);
    }

    private function attributes(array $data): array
    {
        return [
            'vendor_id' => $data['vendor_id'],
            'voucher_no' => $data['voucher_no'],
            'voucher_date' => $data['date'],
            'net_amount' => array_sum(array_map(fn ($line) => (int) $line['qty'] * (int) $line['rate'], $data['lines'])),
        ];
    }

    /** Takes the voucher's old lines out of stock, then saves the new lines and adds them to stock. */
    private function saveLines(Voucher $voucher, array $lines): void
    {
        foreach (VoucherDetail::query()->where('voucher_id', $voucher->id)->get() as $old) {
            Item::query()->whereKey($old->item_id)->update(['qty' => DB::raw('COALESCE(qty, 0) - ' . (int) $old->qty)]);
            $old->delete();
        }
        foreach ($lines as $line) {
            Item::query()->whereKey($line['item_id'])->update(['qty' => DB::raw('COALESCE(qty, 0) + ' . (int) $line['qty'])]);
            (new VoucherDetail())->forceFill([
                'voucher_id' => $voucher->id, 'item_id' => $line['item_id'], 'qty' => $line['qty'], 'rate' => $line['rate'],
            ])->save();
        }
    }

    private function summary(Voucher $voucher): array
    {
        return [
            'id' => $voucher->id,
            'voucher_no' => $voucher->voucher_no,
            'date' => $voucher->getRawOriginal('voucher_date'),
            'vendor' => $voucher->vendor_id ? ['id' => (int) $voucher->vendor_id, 'name' => $voucher->vendor_name ?? 'Removed vendor'] : null,
            'amount' => Money::toApi($voucher->net_amount),
            'lines_count' => (int) ($voucher->details_count ?? $voucher->Details?->count() ?? 0),
        ];
    }
}
