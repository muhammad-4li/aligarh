<?php

namespace App\Http\Controllers\Spa\V1\Staff;

use App\Model\Employee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use App\OpenApi\Spa\StaffInput;
use App\OpenApi\Spa\StaffListResponse;
use App\OpenApi\Spa\StaffMemberResponse;
use Illuminate\Http\JsonResponse;
use OpenApi\Spec as OA;
use Symfony\Component\HttpFoundation\Response;


class EmployeeController extends StaffController
{
    protected function model(): string { return Employee::class; }

    protected function path(): string { return 'employees'; }

    protected function legacyFolder(): string { return 'employee'; }

    protected function jobColumn(): string { return 'role'; }

    protected function photoColumn(): string { return 'img_dir'; }

    protected function photoUrlColumn(): string { return 'img_url'; }

    /** Employee 1 is the developer's own record and is never listed, as in the classic screens. */
    protected function baseQuery(): Builder
    {
        return Employee::query()->notDeveloper();
    }

    protected function searchColumns(): array
    {
        return ['name', 'phone', 'email', 'id_card', 'role'];
    }

    // The employees table does not allow empty photo columns.
    protected function emptyPhotoValue(): ?string { return ''; }

    protected function createDefaults(): array
    {
        return ['img_dir' => '', 'img_url' => ''];
    }

    protected function rules(?Model $person): array
    {
        return [
            'role' => ['required', 'string', 'max:255'],
            'religion' => ['required', 'string', 'max:255'],
            'qualification' => ['nullable', 'string', 'max:1024'],
        ];
    }

    protected function extra(Model $person): array
    {
        return ['role' => $person->role ?: null, 'qualification' => $person->qualification ?: null];
    }

    /** Records made by the system (created_by 0) may only be changed by the first user, as before. */
    protected function guardEditable(Request $request, Model $person): void
    {
        abort_if((int) $person->created_by === 0 && (int) $request->user()->id !== 1, 403, "{$person->name} was set up by the system and cannot be changed here.");
    }

    #[OA\Operation\Get(path: '/employees', operationId: 'listEmployees', summary: 'Employees, by name', tags: ['Staff'])]
    #[OA\Parameter\Query(name: 'search', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'sort', schema: new OA\Schema(type: 'string', enum: ['name', '-name', 'date_of_joining', '-date_of_joining']))]
    #[OA\Parameter\Query(name: 'filter[gender]', schema: new OA\Schema(type: 'string', enum: ['Male', 'Female']))]
    #[OA\Parameter\Query(name: 'filter[login]', description: '1 has a sign-in, 0 has none', schema: new OA\Schema(type: 'string', enum: ['1', '0']))]
    #[OA\Parameter\Query(name: 'filter[job]', description: 'One of `jobs` in the answer', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'filter[joined_from]', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[joined_to]', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[missing]', schema: new OA\Schema(type: 'string', enum: ['phone']))]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'per_page', schema: new OA\Schema(type: 'integer', maximum: 100))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StaffListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): JsonResponse { return parent::index($request); }

    #[OA\Operation\Get(path: '/employees/{id}', operationId: 'showEmployee', summary: 'One of the employees', tags: ['Staff'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StaffMemberResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id): JsonResponse { return parent::show($id); }

    #[OA\Operation\Post(path: '/employees', operationId: 'addEmployee', summary: 'Add one', tags: ['Staff'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(StaffInput::class))]
    #[OA\Response(response: 201, description: 'Added', content: new OA\Schema\Ref(StaffMemberResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse { return parent::store($request); }

    #[OA\Operation\Put(path: '/employees/{id}', operationId: 'updateEmployee', summary: 'Change the details', tags: ['Staff'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(StaffInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(StaffMemberResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, int $id): JsonResponse { return parent::update($request, $id); }

    #[OA\Operation\Get(path: '/employees/{id}/photo', operationId: 'EmployeePhoto', summary: 'The photo', tags: ['Staff'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'The picture')]
    #[OA\Response(response: 404, description: 'No photo')]
    public function photo(int $id): Response { return parent::photo($id); }

    #[OA\Operation\Post(path: '/employees/{id}/photo', operationId: 'uploadEmployeePhoto', summary: 'Set the photo (JPG, PNG or WebP up to 8 MB, shrunk to 800 x 800)', tags: ['Staff'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(type: 'object', required: ['photo'], properties: [new OA\Property(property: 'photo', schema: new OA\Schema(type: 'string', format: 'binary'))])))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(StaffMemberResponse::class))]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function uploadPhoto(Request $request, int $id): JsonResponse { return parent::uploadPhoto($request, $id); }

    #[OA\Operation\Delete(path: '/employees/{id}/photo', operationId: 'removeEmployeePhoto', summary: 'Remove the photo', tags: ['Staff'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Removed', content: new OA\Schema\Ref(StaffMemberResponse::class))]
    public function removePhoto(Request $request, int $id): JsonResponse { return parent::removePhoto($request, $id); }
}
