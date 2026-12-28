<?php

namespace App\Http\Controllers\Spa\V1\Enquiries;

use App\Http\Controllers\Controller;
use App\Http\Requests\Spa\Enquiries\SaveEnquiryRequest;
use App\Http\Resources\Spa\Enquiries\EnquiryResource;
use App\Model\VisitorStudent;
use App\OpenApi\Spa\EnquiryInput;
use App\OpenApi\Spa\EnquiryListResponse;
use App\OpenApi\Spa\EnquiryResponse;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use OpenApi\Spec as OA;

/** Admission enquiries ("visitors" in the classic screens): families who asked about admission. */
class EnquiryController extends Controller
{
    #[OA\Operation\Get(path: '/enquiries', operationId: 'listEnquiries', summary: 'Admission enquiries, newest visit first', tags: ['Enquiries'])]
    #[OA\Parameter\Query(name: 'search', description: 'Child\'s or father\'s name, phone, email or previous school', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'sort', schema: new OA\Schema(type: 'string', enum: ['name', '-name', 'date_of_visiting', '-date_of_visiting']))]
    #[OA\Parameter\Query(name: 'filter[class_id]', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'filter[from]', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[to]', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[status]', schema: new OA\Schema(type: 'string', enum: ['waiting', 'admitted']))]
    #[OA\Parameter\Query(name: 'filter[gender]', schema: new OA\Schema(type: 'string', enum: ['Male', 'Female']))]
    #[OA\Parameter\Query(name: 'filter[last_school]', description: 'One of `schools` in the answer', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'per_page', schema: new OA\Schema(type: 'integer', maximum: 100))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(EnquiryListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = $this->query();

        $status = $request->input('filter.status');
        if ($status === 'waiting') {
            $query->whereNull('visitor_students.student_id');
        } elseif ($status === 'admitted') {
            $query->whereNotNull('visitor_students.student_id');
        }

        ListQuery::applyChoice($query, 'visitor_students.last_school', ListQuery::filters($request)['last_school'] ?? null);

        $page = ListQuery::for($request)
            ->searchable('visitor_students.name', 'visitor_students.father_name', 'visitor_students.phone', 'visitor_students.email', 'visitor_students.last_school')
            ->sortable(['name' => 'visitor_students.name', 'date_of_visiting' => 'visitor_students.date_of_visiting'])
            ->filterable(['class_id' => 'visitor_students.class_id', 'gender' => 'visitor_students.gender'])
            ->datedBy('visitor_students.date_of_visiting')
            ->defaultSort('-date_of_visiting')
            ->paginate($query);

        return EnquiryResource::collection($page)->additional(['schools' => ListQuery::choices(VisitorStudent::query(), 'last_school')]);
    }

    #[OA\Operation\Get(path: '/enquiries/{enquiry}', operationId: 'showEnquiry', summary: 'One admission enquiry', tags: ['Enquiries'])]
    #[OA\Parameter\Path(name: 'enquiry', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(EnquiryResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No such enquiry')]
    public function show(int $enquiry): EnquiryResource
    {
        return new EnquiryResource($this->query()->findOrFail($enquiry));
    }

    #[OA\Operation\Post(path: '/enquiries', operationId: 'addEnquiry', summary: 'Record an admission enquiry', tags: ['Enquiries'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(EnquiryInput::class))]
    #[OA\Response(response: 201, description: 'Saved', content: new OA\Schema\Ref(EnquiryResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(SaveEnquiryRequest $request): JsonResponse
    {
        $enquiry = new VisitorStudent;
        $enquiry->forceFill($request->validated())->save(); // session and created_by are set by the model

        return $this->show($enquiry->id)->response()->setStatusCode(201);
    }

    #[OA\Operation\Put(path: '/enquiries/{enquiry}', operationId: 'updateEnquiry', summary: 'Change an admission enquiry', tags: ['Enquiries'])]
    #[OA\Parameter\Path(name: 'enquiry', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(EnquiryInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(EnquiryResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(SaveEnquiryRequest $request, VisitorStudent $enquiry): EnquiryResource
    {
        $enquiry->forceFill($request->validated() + ['updated_by' => $request->user()->id])->save();

        return $this->show($enquiry->id);
    }

    #[OA\Operation\Delete(path: '/enquiries/{enquiry}', operationId: 'deleteEnquiry', summary: 'Delete an admission enquiry', description: 'An admitted student stays; only the enquiry note goes.', tags: ['Enquiries'])]
    #[OA\Parameter\Path(name: 'enquiry', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 204, description: 'Deleted')]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function destroy(VisitorStudent $enquiry): Response
    {
        $enquiry->delete();

        return response()->noContent();
    }

    private function query(): Builder
    {
        return VisitorStudent::query()
            ->leftJoin('students as admitted', 'admitted.id', '=', 'visitor_students.student_id')
            ->select('visitor_students.*', 'admitted.name as admitted_name')
            ->with('StdClass:id,name');
    }
}
