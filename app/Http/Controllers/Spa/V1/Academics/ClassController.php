<?php

namespace App\Http\Controllers\Spa\V1\Academics;

use App\Http\Controllers\Controller;
use App\Model\Classe;
use App\Model\Section;
use App\OpenApi\Spa\SchoolClassInput;
use App\OpenApi\Spa\SchoolClassesResponse;
use App\OpenApi\Spa\SchoolClassResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use OpenApi\Spec as OA;

/**
 * Classes with their sections. Changing a class's GR prefix affects new admissions only: GR numbers
 * already given keep their old prefix (D15, D19). The classic screen rewrote them.
 */
class ClassController extends Controller
{
    #[OA\Operation\Get(path: '/classes', operationId: 'listClasses', summary: 'Classes in order, with sections, class teacher and counts', tags: ['Academics'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(SchoolClassesResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(): JsonResponse
    {
        $classes = Classe::query()
            ->with(['Teacher:id,name', 'Section' => fn ($query) => $query->with('Teacher:id,name')->withCount(['Students as studying_count' => fn ($q) => $q->where('active', 1)])])
            ->withCount(['ActiveStudents as studying_count', 'Subject as subjects_count'])
            ->orderBy('numeric_name')->orderBy('name')
            ->get();

        return response()->json(['data' => $classes->map(fn ($class) => $this->toApi($class))]);
    }

    #[OA\Operation\Post(path: '/classes', operationId: 'addClass', summary: 'Add a class', description: 'A first section, "Section A" (A), is added with it, as in the classic screen.', tags: ['Academics'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(SchoolClassInput::class))]
    #[OA\Response(response: 201, description: 'Added', content: new OA\Schema\Ref(SchoolClassResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $class = DB::transaction(function () use ($data, $request) {
            $class = new Classe;
            $class->forceFill($data + ['created_by' => $request->user()->id])->save();
            (new Section)->forceFill([
                'name' => 'Section A', 'nick_name' => 'A', 'class_id' => $class->id, 'teacher_id' => $class->teacher_id,
                'capacity' => 0, 'created_by' => $request->user()->id,
            ])->save();

            return $class;
        });

        return response()->json(['data' => $this->fresh($class->id)], 201);
    }

    #[OA\Operation\Put(path: '/classes/{class}', operationId: 'updateClass', summary: 'Change a class', tags: ['Academics'])]
    #[OA\Parameter\Path(name: 'class', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(SchoolClassInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(SchoolClassResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, Classe $class): JsonResponse
    {
        $class->forceFill($this->validated($request, $class) + ['updated_by' => $request->user()->id])->save();

        return response()->json(['data' => $this->fresh($class->id)]);
    }

    private function validated(Request $request, ?Classe $class = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:128', Rule::unique('classes', 'name')->ignore($class?->id)],
            'numeric_name' => ['required', 'integer', 'min:-10', 'max:100'],
            'gr_prefix' => ['required', 'string', 'max:12', 'regex:/^[A-Za-z0-9]+$/'],
            'teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')],
        ], [
            'name.unique' => 'There is already a class with this name.',
            'numeric_name.required' => 'Give the class a number for ordering, e.g. 1 for Class 1, 0 for Prep.',
            'gr_prefix.regex' => 'Use letters and numbers only.',
        ]);

        return ['name' => $data['name'], 'numeric_name' => $data['numeric_name'], 'prifix' => $data['gr_prefix'], 'teacher_id' => $data['teacher_id'] ?? null];
    }

    private function fresh(int $id): array
    {
        $class = Classe::query()
            ->with(['Teacher:id,name', 'Section' => fn ($query) => $query->with('Teacher:id,name')->withCount(['Students as studying_count' => fn ($q) => $q->where('active', 1)])])
            ->withCount(['ActiveStudents as studying_count', 'Subject as subjects_count'])
            ->findOrFail($id);

        return $this->toApi($class);
    }

    private function toApi(Classe $class): array
    {
        return [
            'id' => $class->id,
            'name' => $class->name,
            'numeric_name' => $class->numeric_name !== null ? (int) $class->numeric_name : null,
            'gr_prefix' => (string) $class->prifix,
            'teacher' => $class->Teacher ? ['id' => $class->Teacher->id, 'name' => $class->Teacher->name] : null,
            'studying' => (int) $class->studying_count,
            'subjects' => (int) $class->subjects_count,
            'sections' => $class->Section->map(fn ($section) => SectionController::toApi($section))->values()->all(),
        ];
    }
}
