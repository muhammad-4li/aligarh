<?php

namespace App\Http\Controllers\Spa\V1\Finance;

use App\Rules\PhoneNumber;
use App\Http\Controllers\Controller;
use App\Model\Vendor;
use App\OpenApi\Spa\VendorInput;
use App\OpenApi\Spa\VendorListResponse;
use App\OpenApi\Spa\VendorResponse;
use App\Support\ListQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Spec as OA;

/** Suppliers the school buys from; vouchers record what was bought from them. */
class VendorController extends Controller
{
    use PagedJson;

    #[OA\Operation\Get(path: '/vendors', operationId: 'listVendors', summary: 'Vendors by name', tags: ['Finance'])]
    #[OA\Parameter\Query(name: 'search', description: 'Name, contact person, phone or email', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'sort', schema: new OA\Schema(type: 'string', enum: ['name', '-name']))]
    #[OA\Parameter\Query(name: 'filter[vouchers]', description: '1 with vouchers, 0 with none', schema: new OA\Schema(type: 'string', enum: ['1', '0']))]
    #[OA\Parameter\Query(name: 'filter[missing]', schema: new OA\Schema(type: 'string', enum: ['phone']))]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'per_page', schema: new OA\Schema(type: 'integer', maximum: 100))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(VendorListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): JsonResponse
    {
        $query = Vendor::query()->withCount('vouchers');
        $filters = ListQuery::filters($request);
        match ($filters['vouchers'] ?? '') {
            '1' => $query->has('vouchers'),
            '0' => $query->doesntHave('vouchers'),
            default => null,
        };
        if (($filters['missing'] ?? '') === 'phone') {
            ListQuery::applyMissing($query, 'phone');
        }
        $page = ListQuery::for($request)->searchable('v_name', 'c_name', 'phone', 'email')
            ->sortable(['name' => 'v_name'])->defaultSort('name')
            ->paginate($query);

        return $this->pageJson($page, fn (Vendor $vendor) => $this->toApi($vendor));
    }

    #[OA\Operation\Post(path: '/vendors', operationId: 'addVendor', summary: 'Add a vendor', tags: ['Finance'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(VendorInput::class))]
    #[OA\Response(response: 201, description: 'Saved', content: new OA\Schema\Ref(VendorResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $vendor = new Vendor();
        $vendor->forceFill($this->validated($request) + ['created_by' => $request->user()->id])->save();

        return response()->json(['data' => $this->toApi($vendor->loadCount('vouchers'))], 201);
    }

    #[OA\Operation\Put(path: '/vendors/{id}', operationId: 'updateVendor', summary: 'Change a vendor', tags: ['Finance'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(VendorInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(VendorResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, int $id): JsonResponse
    {
        $vendor = Vendor::query()->findOrFail($id);
        $vendor->forceFill($this->validated($request) + ['updated_by' => $request->user()->id])->save();

        return response()->json(['data' => $this->toApi($vendor->loadCount('vouchers'))]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32', new PhoneNumber()],
            'address' => ['nullable', 'string', 'max:2048'],
        ], ['contact_person.required' => 'Enter the name of the person you deal with.']);

        return ['v_name' => $data['name'], 'c_name' => $data['contact_person'], 'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null, 'address' => $data['address'] ?? null];
    }

    private function toApi(Vendor $vendor): array
    {
        return [
            'id' => $vendor->id,
            'name' => $vendor->v_name,
            'contact_person' => $vendor->c_name,
            'email' => $vendor->email,
            'phone' => $vendor->phone,
            'address' => $vendor->address,
            'vouchers' => (int) ($vendor->vouchers_count ?? 0),
        ];
    }
}
