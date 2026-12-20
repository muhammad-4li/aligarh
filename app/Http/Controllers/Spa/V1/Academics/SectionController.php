<?php

namespace App\Http\Controllers\Spa\V1\Academics;

use App\Http\Controllers\Controller;
use App\Model\Section;
use App\OpenApi\Spa\SectionInput;
use App\OpenApi\Spa\SectionResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenApi\Spec as OA;

/** Sections of a class. The nick name is the middle of new GR numbers (C1 + A + -15). */
class SectionController extends Controller
{
    #[OA\Operation\Post(path: '/sections', operationId: 'addSection', summary: 'Add a section to a class', tags: ['Academics'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(SectionInput::class))]
    #[OA\Response(response: 201, description: 'Added', content: new OA\Schema\Ref(SectionResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $section = new Section;
        $section->forceFill($this->validated($request) + ['created_by' => $request->user()->id])->save();

        return response()->json(['data' => self::toApi($section->loadCount(['Students as studying_count' => fn ($q) => $q->where('active', 1)])->load('Teacher:id,name'))], 201);
    }

    #[OA\Operation\Put(path: '/sections/{section}', operationId: 'updateSection', summary: 'Change a section', description: 'A new nick name is used for new GR numbers only.', tags: ['Academics'])]
    #[OA\Parameter\Path(name: 'section', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(SectionInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(SectionResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, Section $section): JsonResponse
    {
        $data = $this->validated($request, $section);
        // Moving a section that has students to another class would leave them out of step.
        if ((int) $data['class_id'] !== (int) $section->class_id && $section->Students()->exists()) {
            return response()->json(['message' => 'This section has students, so it cannot move to another class.', 'errors' => ['class_id' => ['This section has students, so it cannot move to another class.']]], 422);
        }
        $section->forceFill($data + ['updated_by' => $request->user()->id])->save();

        return response()->json(['data' => self::toApi($section->loadCount(['Students as studying_count' => fn ($q) => $q->where('active', 1)])->load('Teacher:id,name'))]);
    }

    private function validated(Request $request, ?Section $section = null): array
    {
        $classId = (int) $request->input('class_id');
        $data = $request->validate([
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')],
            'name' => ['required', 'string', 'max:64', Rule::unique('sections', 'name')->where('class_id', $classId)->ignore($section?->id)],
            'nick_name' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9]+$/', Rule::unique('sections', 'nick_name')->where('class_id', $classId)->ignore($section?->id)],
            'capacity' => ['required', 'integer', 'min:0', 'max:1000'],
            'teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')],
        ], [
            'name.unique' => 'This class already has a section with this name.',
            'nick_name.unique' => 'Another section of this class uses this short name.',
            'nick_name.regex' => 'Use letters and numbers only, e.g. A.',
        ]);

        return $data + ['teacher_id' => null];
    }

    public static function toApi(Section $section): array
    {
        return [
            'id' => $section->id,
            'class_id' => (int) $section->class_id,
            'name' => $section->name,
            'nick_name' => (string) $section->nick_name,
            'capacity' => (int) $section->capacity,
            'teacher' => $section->Teacher ? ['id' => $section->Teacher->id, 'name' => $section->Teacher->name] : null,
            'studying' => (int) ($section->studying_count ?? 0),
        ];
    }
}
