<?php

namespace App\Http\Controllers\Spa\V1\Staff;

use App\Model\Classe;
use App\Model\Section;
use App\Model\Subject;
use App\Model\Teacher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use App\OpenApi\Spa\StaffInput;
use App\OpenApi\Spa\StaffListResponse;
use App\OpenApi\Spa\StaffMemberResponse;
use Illuminate\Http\JsonResponse;
use OpenApi\Spec as OA;
use Symfony\Component\HttpFoundation\Response;


class TeacherController extends StaffController
{
    protected function model(): string { return Teacher::class; }

    protected function path(): string { return 'teachers'; }

    protected function legacyFolder(): string { return 'teacher'; }

    protected function jobColumn(): string { return 'subject'; }

    protected function photoColumn(): string { return 'image_dir'; }

    protected function photoUrlColumn(): string { return 'image_url'; }

    /** The list also says what each teacher has: class-teacher sections, subjects and periods a week. */
    protected function baseQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return Teacher::query()
            ->withCount(['subjects', 'routines as periods_count'])
            ->with(['sections:id,name,class_id,teacher_id', 'sections.Classe:id,name']);
    }

    protected function narrow(\Illuminate\Database\Eloquent\Builder $query, array $filters): \Illuminate\Database\Eloquent\Builder
    {
        match ($filters['class_teacher'] ?? '') {
            '1' => $query->whereHas('sections'),
            '0' => $query->whereDoesntHave('sections'),
            default => null,
        };

        return parent::narrow($query, $filters);
    }

    protected function searchColumns(): array
    {
        return ['name', 'phone', 'email', 'id_card', 'subject', 'qualification'];
    }

    protected function rules(?Model $person): array
    {
        return [
            'f_name' => ['nullable', 'string', 'max:255'],
            'husband_name' => ['nullable', 'string', 'max:255'],
            'religion' => ['nullable', 'string', 'max:255'],
            'qualification' => ['required', 'string', 'max:1024'],
            'subject' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function extra(Model $person): array
    {
        return [
            'subject' => $person->subject ?: null,
            'father_name' => $person->f_name ?: null,
            'husband_name' => $person->husband_name ?: null,
            'qualification' => $person->qualification ?: null,
            'class_teacher_of' => $person->relationLoaded('sections')
                ? $person->sections->map(fn ($section) => trim(($section->Classe?->name ?? '') . ' ' . $section->name))->values()->all()
                : [],
            'subjects_count' => (int) ($person->subjects_count ?? 0),
            'periods_count' => (int) ($person->periods_count ?? 0),
        ];
    }


    #[OA\Operation\Get(path: '/teachers', operationId: 'listTeachers', summary: 'Teachers, by name', tags: ['Staff'])]
    #[OA\Parameter\Query(name: 'search', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'sort', schema: new OA\Schema(type: 'string', enum: ['name', '-name', 'date_of_joining', '-date_of_joining']))]
    #[OA\Parameter\Query(name: 'filter[gender]', schema: new OA\Schema(type: 'string', enum: ['Male', 'Female']))]
    #[OA\Parameter\Query(name: 'filter[login]', description: '1 has a sign-in, 0 has none', schema: new OA\Schema(type: 'string', enum: ['1', '0']))]
    #[OA\Parameter\Query(name: 'filter[job]', description: 'One of `jobs` in the answer', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'filter[joined_from]', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[joined_to]', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[missing]', schema: new OA\Schema(type: 'string', enum: ['phone']))]
    #[OA\Parameter\Query(name: 'filter[class_teacher]', description: '1 class teacher of a section, 0 of none', schema: new OA\Schema(type: 'string', enum: ['1', '0']))]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'per_page', schema: new OA\Schema(type: 'integer', maximum: 100))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StaffListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): JsonResponse { return parent::index($request); }

    #[OA\Operation\Get(path: '/teachers/{id}', operationId: 'showTeacher', summary: 'One of the teachers', tags: ['Staff'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StaffMemberResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id): JsonResponse { return $this->withTeaching(parent::show($id), $id); }

    #[OA\Operation\Post(path: '/teachers', operationId: 'addTeacher', summary: 'Add one', tags: ['Staff'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(StaffInput::class))]
    #[OA\Response(response: 201, description: 'Added', content: new OA\Schema\Ref(StaffMemberResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse { return parent::store($request); }

    #[OA\Operation\Put(path: '/teachers/{id}', operationId: 'updateTeacher', summary: 'Change the details', tags: ['Staff'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(StaffInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(StaffMemberResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, int $id): JsonResponse { return parent::update($request, $id); }

    #[OA\Operation\Get(path: '/teachers/{id}/photo', operationId: 'TeacherPhoto', summary: 'The photo', tags: ['Staff'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'The picture')]
    #[OA\Response(response: 404, description: 'No photo')]
    public function photo(int $id): Response { return parent::photo($id); }

    #[OA\Operation\Post(path: '/teachers/{id}/photo', operationId: 'uploadTeacherPhoto', summary: 'Set the photo (JPG, PNG or WebP up to 8 MB, shrunk to 800 x 800)', tags: ['Staff'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(type: 'object', required: ['photo'], properties: [new OA\Property(property: 'photo', schema: new OA\Schema(type: 'string', format: 'binary'))])))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(StaffMemberResponse::class))]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function uploadPhoto(Request $request, int $id): JsonResponse { return parent::uploadPhoto($request, $id); }

    #[OA\Operation\Delete(path: '/teachers/{id}/photo', operationId: 'removeTeacherPhoto', summary: 'Remove the photo', tags: ['Staff'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Removed', content: new OA\Schema\Ref(StaffMemberResponse::class))]
    public function removePhoto(Request $request, int $id): JsonResponse { return parent::removePhoto($request, $id); }

    /** What the teacher looks after: classes, sections and subjects. */
    private function withTeaching(JsonResponse $response, int $id): JsonResponse
    {
        $data = $response->getData(true);
        $data['data']['teaches'] = [
            'classes' => Classe::where('teacher_id', $id)->orderBy('numeric_name')->get(['id', 'name'])->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values(),
            'sections' => Section::with('Classe:id,name')->where('teacher_id', $id)->get()->map(fn ($s) => ['id' => $s->id, 'name' => trim(($s->Classe?->name ?? '') . ' ' . $s->name)])->values(),
            'subjects' => Subject::with('Classe:id,name')->where('teacher_id', $id)->get()->map(fn ($s) => ['id' => $s->id, 'name' => trim($s->name . ' (' . ($s->Classe?->name ?? '') . ')')])->values(),
        ];

        return response()->json($data);
    }
}
