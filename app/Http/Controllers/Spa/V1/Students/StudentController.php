<?php

namespace App\Http\Controllers\Spa\V1\Students;

use App\Http\Controllers\Controller;
use App\Http\Resources\Spa\Students\StudentListResource;
use App\Model\Classe;
use App\Model\Student;
use App\OpenApi\Spa\StudentListResponse;
use App\Support\ListQuery;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use OpenApi\Spec as OA;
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

        $withFees = $this->permissions->allows($request->user(), 'fee.index');

        return StudentListResource::collection($page->through(fn ($student) => new StudentListResource($student, $withFees)));
    }

    #[OA\Operation\Get(path: '/students/{student}/photo', operationId: 'studentPhoto', summary: 'The student\'s photo', tags: ['Students'])]
    #[OA\Parameter\Path(name: 'student', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'The image', content: [new OA\MediaType(mediaType: 'image/*')])]
    #[OA\Response(response: 404, description: 'No photo')]
    public function photo(Student $student): Response
    {
        abort_if(! $student->image_dir || ! Storage::exists($student->image_dir), 404, 'No photo.');

        return response(Storage::get($student->image_dir), 200, [
            'Content-Type' => Storage::mimeType($student->image_dir) ?: 'image/jpeg',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
