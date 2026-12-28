<?php

namespace App\Http\Controllers\Spa\V1\Students;

use App\Http\Controllers\Controller;
use App\Http\Requests\Spa\Students\AdmitStudentRequest;
use App\Http\Requests\Spa\Students\LeaveSchoolRequest;
use App\Http\Requests\Spa\Students\StudentPhotoRequest;
use App\Http\Requests\Spa\Students\UpdateStudentRequest;
use App\Http\Resources\Spa\Students\StudentInvoiceResource;
use App\Http\Resources\Spa\Students\StudentListResource;
use App\Http\Resources\Spa\Students\StudentProfileResource;
use App\Model\InvoiceMaster;
use App\Model\Classe;
use App\Model\Student;
use App\OpenApi\Spa\AdmissionInfoResponse;
use App\OpenApi\Spa\IdCardResponse;
use App\Support\Dates;
use App\OpenApi\Spa\StudentInvoicesResponse;
use App\OpenApi\Spa\StudentInput;
use App\OpenApi\Spa\StudentListResponse;
use App\OpenApi\Spa\StudentProfileResponse;
use App\Services\Fees\FeeScenario;
use App\Services\Students\StudentAdmission;
use App\Services\Files\Photos;
use App\Services\Students\StudentFilters;
use App\Services\Students\StudentPhoto;
use App\Support\ListQuery;
use App\Support\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/** Students of the academic session the user works in. */
class StudentController extends Controller
{
    public function __construct(private Permissions $permissions) {}

    #[OA\Operation\Get(path: '/students', operationId: 'listStudents', summary: 'Students of the user\'s academic session', tags: ['Students'])]
    #[OA\Parameter\Query(name: 'search', description: 'Name, father\'s name, GR number or phone', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'sort', schema: new OA\Schema(type: 'string', enum: ['name', '-name', 'gr_no', '-gr_no', 'date_of_admission', '-date_of_admission', 'class', '-class']))]
    #[OA\Parameter\Query(name: 'filter[class_id]', schema: new OA\Schema(type: 'string', description: 'One or more ids, comma separated'))]
    #[OA\Parameter\Query(name: 'filter[section_id]', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'filter[gender]', schema: new OA\Schema(type: 'string', enum: ['Male', 'Female']))]
    #[OA\Parameter\Query(name: 'filter[active]', schema: new OA\Schema(type: 'string', enum: ['1', '0'], description: '1 studying (default), 0 left'))]
    #[OA\Parameter\Query(name: 'filter[admitted_from]', description: 'Admitted on or after this day', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[admitted_to]', description: 'Admitted on or before this day', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[age_from]', description: 'Age today in whole years, at least', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'filter[age_to]', description: 'Age today in whole years, at most', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'filter[missing]', description: 'Students without this detail', schema: new OA\Schema(type: 'string', enum: ['phone', 'photo']))]
    #[OA\Parameter\Query(name: 'filter[discount]', description: '1 with a monthly discount, 0 without. Needs fee.index, ignored otherwise', schema: new OA\Schema(type: 'string', enum: ['1', '0']))]
    #[OA\Parameter\Query(name: 'filter[fee]', description: 'By the latest invoice. Needs fee.index, ignored otherwise', schema: new OA\Schema(type: 'string', enum: ['unpaid', 'paid', 'none']))]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'per_page', schema: new OA\Schema(type: 'integer', maximum: 100))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StudentListResponse::class))]
    #[OA\Response(response: 401, ref: '#/components/responses/Unauthenticated')]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Student::query()
            ->join('academic_session_history as history', function ($join) use ($request) {
                $join->on('history.student_id', '=', 'students.id')
                    ->where('history.academic_session_id', $request->user()->academic_session);
            })
            ->leftJoin('classes', 'classes.id', '=', 'history.class_id')
            ->select('students.*', 'history.class_id as session_class_id')
            ->with(['Section:id,name', 'Guardian:id,name', 'lastInvoice:id,student_id,paid_amount']);

        if (! $request->has('filter.active')) {
            $query->where('students.active', 1);
        }

        $withFees = $this->permissions->allows($request->user(), 'fee.index');
        StudentFilters::apply($query, (array) $request->query('filter', []), $withFees);

        $page = ListQuery::for($request)
            ->searchable('students.name', 'students.father_name', 'students.gr_no', 'students.phone')
            ->sortable([
                'name' => 'students.name',
                'gr_no' => 'students.gr_no',
                'date_of_admission' => 'students.date_of_admission',
                'class' => 'classes.numeric_name',
            ])
            ->filterable([
                'class_id' => 'history.class_id',
                'section_id' => 'students.section_id',
                'gender' => 'students.gender',
                'active' => 'students.active',
            ])
            ->defaultSort('name')
            ->paginate($query);

        // Class names for the page in one query (the class of the session, not the current one).
        $classes = Classe::whereIn('id', $page->getCollection()->pluck('session_class_id')->unique())->get(['id', 'name'])->keyBy('id');
        $page->getCollection()->each(fn ($student) => $student->setRelation('sessionClass', $classes->get($student->session_class_id)));

        return StudentListResource::collection($page->through(fn ($student) => new StudentListResource($student, $withFees)));
    }

    #[OA\Operation\Get(path: '/students/{student}/photo', operationId: 'studentPhoto', summary: 'The student\'s photo', tags: ['Students'])]
    #[OA\Parameter\Path(name: 'student', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'The image', content: [new OA\MediaType(mediaType: 'image/*')])]
    #[OA\Response(response: 404, description: 'No photo')]
    public function photo(Student $student, Photos $photos): Response
    {
        return $photos->response($student->image_dir, 3600);
    }

    #[OA\Operation\Get(path: '/students/{student}', operationId: 'showStudent', summary: 'A student\'s profile', tags: ['Students'])]
    #[OA\Parameter\Path(name: 'student', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StudentProfileResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'No such student')]
    public function show(Request $request, Student $student): StudentProfileResource
    {
        $student->load([
            'StdClass:id,name',
            'Section:id,name',
            'Guardian.Students' => fn ($query) => $query->select('id', 'guardian_id', 'name', 'gr_no', 'class_id', 'active')->with('StdClass:id,name'),
            'Certificates:id,student_id,title',
            'ParentInterview:id,student_id',
            'AdditionalFee',
        ]);

        return new StudentProfileResource($student, $this->permissions->allows($request->user(), 'fee.index'));
    }

    #[OA\Operation\Post(path: '/students/{student}/leave', operationId: 'studentLeaves', summary: 'Record that a student has left the school', description: 'The student stops counting as studying. This cannot be undone here; a returning student is admitted again.', tags: ['Students'])]
    #[OA\Parameter\Path(name: 'student', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\MediaType\Json(
        required: ['date_of_leaving'],
        properties: [
            new OA\Property(property: 'date_of_leaving', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Property(property: 'cause_of_leaving', schema: new OA\Schema(type: ['string', 'null'], maxLength: 1024)),
        ],
    ))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(StudentProfileResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function leave(LeaveSchoolRequest $request, Student $student): StudentProfileResource
    {
        $student->forceFill([
            'date_of_leaving' => $request->input('date_of_leaving'),
            'cause_of_leaving' => $request->input('cause_of_leaving'),
            'active' => 0,
            'updated_by' => $request->user()->id,
        ])->save();

        return $this->show($request, $student->refresh());
    }

    #[OA\Operation\Get(path: '/students/{student}/invoices', operationId: 'studentInvoices', summary: 'A student\'s fee invoices, newest first', tags: ['Students'])]
    #[OA\Parameter\Path(name: 'student', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StudentInvoicesResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function invoices(Student $student): AnonymousResourceCollection
    {
        $invoices = InvoiceMaster::query()
            ->where('student_id', $student->id)
            ->with('InvoiceMonths')
            ->orderByDesc('id')
            ->get();

        return StudentInvoiceResource::collection($invoices);
    }

    #[OA\Operation\Get(path: '/students/admission-info', operationId: 'admissionInfo', summary: 'How many more students the school may admit', tags: ['Students'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(AdmissionInfoResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function admissionInfo(): JsonResponse
    {
        $left = StudentAdmission::placesLeft();
        $capacity = $left === null ? null : (int) tenant('system_info')['general']['student_capacity'];

        return response()->json(['data' => [
            'capacity' => $capacity,
            'studying' => Student::active()->count(),
            'places_left' => $left,
            'default_fees' => ($fees = app(FeeScenario::class)->current()) + ['total' => FeeScenario::total($fees), 'studying' => Student::active()->count()],
        ]]);
    }

    #[OA\Operation\Post(path: '/students', operationId: 'admitStudent', summary: 'Admit a student', description: 'The GR number is the class prefix, the section nick name, "-" and gr_number; it is kept when the class changes later. The photo is sent afterwards to /students/{student}/photo.', tags: ['Students'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(StudentInput::class))]
    #[OA\Response(response: 201, description: 'Admitted', content: new OA\Schema\Ref(StudentProfileResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 409, description: 'The school has as many students as its plan allows', content: new OA\Schema\Ref(\App\OpenApi\Spa\Message::class))]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(AdmitStudentRequest $request, StudentAdmission $admission): JsonResponse
    {
        if (StudentAdmission::placesLeft() === 0) {
            return response()->json(['message' => 'The school is full: it has as many students as its plan allows. Ask the school owner to raise the limit.'], 409);
        }

        $student = $admission->admit($request->validated(), $request->user());

        return $this->show($request, $student)->response()->setStatusCode(201);
    }

    #[OA\Operation\Put(path: '/students/{student}', operationId: 'updateStudent', summary: 'Change a student\'s details', description: 'Fees are changed in the fee module. class_id and section_id are used only for users who may change the class.', tags: ['Students'])]
    #[OA\Parameter\Path(name: 'student', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(StudentInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(StudentProfileResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(UpdateStudentRequest $request, Student $student, StudentAdmission $admission): StudentProfileResource
    {
        $mayChangeClass = $this->permissions->allows($request->user(), 'students.class_edit');
        $admission->update($student, $request->validated(), $request->user(), $mayChangeClass);

        return $this->show($request, $student->refresh());
    }

    #[OA\Operation\Post(path: '/students/{student}/photo', operationId: 'uploadStudentPhoto', summary: 'Set the student\'s photo', description: 'JPG, PNG or WebP up to 8 MB; it is shrunk to fit 800 x 800.', tags: ['Students'])]
    #[OA\Parameter\Path(name: 'student', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(
        type: 'object',
        required: ['photo'],
        properties: [new OA\Property(property: 'photo', schema: new OA\Schema(type: 'string', format: 'binary'))],
    )))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(StudentProfileResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function uploadPhoto(StudentPhotoRequest $request, Student $student, StudentPhoto $photos): StudentProfileResource
    {
        try {
            $photos->save($student, $request->file('photo'));
        } catch (RuntimeException $failure) {
            throw ValidationException::withMessages(['photo' => $failure->getMessage()]);
        }

        return $this->show($request, $student->refresh());
    }

    #[OA\Operation\Delete(path: '/students/{student}/photo', operationId: 'removeStudentPhoto', summary: 'Remove the student\'s photo', tags: ['Students'])]
    #[OA\Parameter\Path(name: 'student', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Removed', content: new OA\Schema\Ref(StudentProfileResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function removePhoto(Request $request, Student $student, StudentPhoto $photos): StudentProfileResource
    {
        $photos->delete($student);

        return $this->show($request, $student->refresh());
    }

    #[OA\Operation\Get(path: '/students/{student}/id-card', operationId: 'studentIdCard', summary: 'What the student\'s ID card shows', tags: ['Students'])]
    #[OA\Parameter\Path(name: 'student', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(IdCardResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function idCard(Student $student): JsonResponse
    {
        $student->load(['Guardian:id,phone', 'AcademicSession:id,title', 'StdClass:id,name', 'Section:id,name']);
        $general = (array) (tenant('system_info')['general'] ?? []);

        return response()->json(['data' => [
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'father_name' => $student->father_name,
                'gr_no' => $student->gr_no,
                'class' => $student->StdClass?->name,
                'section' => $student->Section?->name,
                'session' => $student->AcademicSession?->title,
                'address' => $student->address ?: null,
                'phone' => $student->Guardian?->phone ?: ($student->phone ?: null),
                'issued_on' => Dates::iso($student->getRawOriginal('created_at')),
                'photo_url' => $student->image_dir ? url("spa-api/v1/students/{$student->id}/photo") : null,
            ],
            'school' => [
                'name' => $general['title'] ?? $general['name'] ?? null,
                'address' => $general['address'] ?? null,
                'phone' => $general['contact_no'] ?? null,
                'logo_url' => ! empty($general['logo']) ? url('system-setting/logo') : null,
            ],
        ]]);
    }
}
