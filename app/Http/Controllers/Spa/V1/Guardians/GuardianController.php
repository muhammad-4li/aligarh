<?php

namespace App\Http\Controllers\Spa\V1\Guardians;

use App\Http\Controllers\Controller;
use App\Http\Requests\Spa\Guardians\StoreGuardianRequest;
use App\Http\Requests\Spa\Guardians\UpdateGuardianRequest;
use App\Http\Resources\Spa\Guardians\GuardianListResource;
use App\Http\Resources\Spa\Guardians\GuardianResource;
use App\Http\Resources\Spa\Students\StudentInvoiceResource;
use App\Model\Guardian;
use App\Model\InvoiceMaster;
use App\OpenApi\Spa\GuardianInput;
use App\OpenApi\Spa\GuardianListResponse;
use App\OpenApi\Spa\GuardianOption;
use App\OpenApi\Spa\GuardianResponse;
use App\OpenApi\Spa\StudentInvoicesResponse;
use App\Services\Students\StudentFilters;
use App\Support\ListQuery;
use App\Support\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Spec as OA;

/** Parents and other guardians, and the children they look after. */
class GuardianController extends Controller
{
    public function __construct(private Permissions $permissions) {}

    #[OA\Operation\Get(path: '/guardians', operationId: 'listGuardians', summary: 'Guardians, with how many children they have', tags: ['Guardians'])]
    #[OA\Parameter\Query(name: 'search', description: 'Name, phone, email or occupation', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'sort', schema: new OA\Schema(type: 'string', enum: ['name', '-name', 'children', '-children']))]
    #[OA\Parameter\Query(name: 'filter[studying]', schema: new OA\Schema(type: 'string', enum: ['1', '0'], description: '1 with a child studying, 0 with none'))]
    #[OA\Parameter\Query(name: 'filter[class_id]', description: 'With a child studying in this class', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'filter[siblings]', description: '1 with two or more children studying', schema: new OA\Schema(type: 'string', enum: ['1']))]
    #[OA\Parameter\Query(name: 'filter[fee]', description: 'A child whose latest invoice is not paid. Ignored for users who do not see fees', schema: new OA\Schema(type: 'string', enum: ['unpaid']))]
    #[OA\Parameter\Query(name: 'filter[missing]', schema: new OA\Schema(type: 'string', enum: ['phone']))]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'per_page', schema: new OA\Schema(type: 'integer', maximum: 100))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(GuardianListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Guardian::query()
            ->withCount(['Students as students_count', 'ActiveStudents as studying_count'])
            ->with(['ActiveStudents' => fn ($query) => $query->select('id', 'name', 'guardian_id', 'class_id', 'section_id', 'image_dir')->with(['StdClass:id,name', 'Section:id,name'])->orderBy('name')]);

        $studying = $request->input('filter.studying');
        if ($studying === '1') {
            $query->has('ActiveStudents');
        } elseif ($studying === '0') {
            $query->doesntHave('ActiveStudents');
        }

        $filters = ListQuery::filters($request);
        if (ctype_digit($filters['class_id'] ?? '')) {
            $query->whereHas('ActiveStudents', fn ($child) => $child->where('class_id', (int) $filters['class_id']));
        }
        if (($filters['siblings'] ?? '') === '1') {
            $query->has('ActiveStudents', '>=', 2);
        }
        if (($filters['missing'] ?? '') === 'phone') {
            ListQuery::applyMissing($query, 'guardians.phone');
        }
        // Children who left can still owe fees, so every child counts. Only for users who see fees.
        if (($filters['fee'] ?? '') === 'unpaid' && $this->permissions->allows($request->user(), 'fee.index')) {
            $query->whereHas('Students', fn ($child) => StudentFilters::apply($child, ['fee' => 'unpaid'], true));
        }

        $page = ListQuery::for($request)
            ->searchable('guardians.name', 'guardians.phone', 'guardians.email', 'guardians.profession')
            ->sortable(['name' => 'guardians.name', 'children' => 'studying_count'])
            ->defaultSort('name')
            ->paginate($query);

        return GuardianListResource::collection($page);
    }

    #[OA\Operation\Get(path: '/guardians/{guardian}', operationId: 'showGuardian', summary: 'A guardian and their children', tags: ['Guardians'])]
    #[OA\Parameter\Path(name: 'guardian', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(GuardianResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No such guardian')]
    public function show(Request $request, Guardian $guardian): GuardianResource
    {
        $guardian->load(['Students' => fn ($query) => $query->with(['StdClass:id,name', 'Section:id,name'])]);

        return new GuardianResource($guardian, $this->permissions->allows($request->user(), 'fee.index'));
    }

    #[OA\Operation\Post(path: '/guardians', operationId: 'addGuardian', summary: 'Add a guardian', tags: ['Guardians'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(GuardianInput::class))]
    #[OA\Response(response: 201, description: 'Added', content: new OA\MediaType\Json(
        required: ['data'],
        properties: [new OA\Property(property: 'data', schema: new OA\Schema\Ref(GuardianOption::class))],
    ))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(StoreGuardianRequest $request): JsonResponse
    {
        $guardian = new Guardian;
        $guardian->forceFill($request->validated() + ['created_by' => $request->user()->id])->save();

        return response()->json(['data' => [
            'id' => $guardian->id,
            'name' => $guardian->name,
            'phone' => $guardian->phone ?: null,
            'email' => $guardian->email ?: null,
        ]], 201);
    }

    #[OA\Operation\Put(path: '/guardians/{guardian}', operationId: 'updateGuardian', summary: 'Change a guardian\'s details', tags: ['Guardians'])]
    #[OA\Parameter\Path(name: 'guardian', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(GuardianInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(GuardianResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(UpdateGuardianRequest $request, Guardian $guardian): GuardianResource
    {
        $guardian->forceFill($request->validated() + ['updated_by' => $request->user()->id])->save();

        return $this->show($request, $guardian);
    }

    #[OA\Operation\Get(path: '/guardians/{guardian}/invoices', operationId: 'guardianInvoices', summary: 'Fee invoices of all the guardian\'s children, newest first', tags: ['Guardians'])]
    #[OA\Parameter\Path(name: 'guardian', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StudentInvoicesResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function invoices(Guardian $guardian): AnonymousResourceCollection
    {
        $invoices = InvoiceMaster::query()
            ->whereIn('student_id', $guardian->Students()->select('id'))
            ->with(['InvoiceMonths', 'Student:id,name'])
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        return StudentInvoiceResource::collection($invoices);
    }
}
