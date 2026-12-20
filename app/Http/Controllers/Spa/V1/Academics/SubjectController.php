<?php

namespace App\Http\Controllers\Spa\V1\Academics;

use App\Http\Controllers\Controller;
use App\Model\Subject;
use App\OpenApi\Spa\SubjectInput;
use App\OpenApi\Spa\SubjectResponse;
use App\OpenApi\Spa\SubjectsResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenApi\Spec as OA;

/** Subjects of each class. An examinable subject may split its marks into parts, e.g. Theory 75 and Practical 25. */
class SubjectController extends Controller
{
    #[OA\Operation\Get(path: '/subjects', operationId: 'listSubjects', summary: 'Subjects, by class', tags: ['Academics'])]
    #[OA\Parameter\Query(name: 'filter[class_id]', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(SubjectsResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): JsonResponse
    {
        $subjects = Subject::query()
            ->with('Teacher:id,name')
            ->when($request->integer('filter.class_id'), fn ($query, $classId) => $query->where('class_id', $classId))
            ->orderBy('class_id')->orderBy('name')
            ->get();

        return response()->json(['data' => $subjects->map(fn ($subject) => $this->toApi($subject))]);
    }

    #[OA\Operation\Post(path: '/subjects', operationId: 'addSubject', summary: 'Add a subject to a class', tags: ['Academics'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(SubjectInput::class))]
    #[OA\Response(response: 201, description: 'Added', content: new OA\Schema\Ref(SubjectResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $subject = new Subject;
        $subject->forceFill($this->validated($request) + ['created_by' => $request->user()->id])->save();

        return response()->json(['data' => $this->toApi($subject->load('Teacher:id,name'))], 201);
    }

    #[OA\Operation\Put(path: '/subjects/{subject}', operationId: 'updateSubject', summary: 'Change a subject', tags: ['Academics'])]
    #[OA\Parameter\Path(name: 'subject', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(SubjectInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(SubjectResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, Subject $subject): JsonResponse
    {
        $subject->forceFill($this->validated($request, $subject) + ['updated_by' => $request->user()->id])->save();

        return response()->json(['data' => $this->toApi($subject->load('Teacher:id,name'))]);
    }

    private function validated(Request $request, ?Subject $subject = null): array
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')],
            'name' => ['required', 'string', 'max:64', Rule::unique('subjects', 'name')->where('class_id', (int) $request->input('class_id'))->ignore($subject?->id)],
            'book' => ['required', 'string', 'max:2000'],
            'teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')],
            'examinable' => ['required', 'boolean'],
            'mark_parts' => ['array', 'max:10'],
            'mark_parts.*.name' => ['required', 'string', 'max:64', 'distinct:ignore_case'],
            'mark_parts.*.marks' => ['required', 'integer', 'min:1', 'max:1000'],
        ], [
            'name.unique' => 'This class already has a subject with this name.',
            'book.required' => 'Enter the book used, or "None".',
            'mark_parts.*.name.required' => 'Name this part, e.g. Theory.',
            'mark_parts.*.name.distinct' => 'Two parts have the same name.',
            'mark_parts.*.marks.required' => 'Enter the marks for this part.',
        ]);

        $parts = $data['examinable'] ? array_values($data['mark_parts'] ?? []) : [];

        return [
            'class_id' => $data['class_id'],
            'name' => $data['name'],
            'book' => $data['book'],
            'teacher_id' => $data['teacher_id'] ?? null,
            'examinable' => $data['examinable'] ? 1 : 0,
            'default_attributes' => $parts ? array_map(fn ($part) => ['name' => $part['name'], 'marks' => (int) $part['marks']], $parts) : null,
        ];
    }

    private function toApi(Subject $subject): array
    {
        return [
            'id' => $subject->id,
            'class_id' => (int) $subject->class_id,
            'name' => $subject->name,
            'book' => $subject->book,
            'teacher' => $subject->Teacher ? ['id' => $subject->Teacher->id, 'name' => $subject->Teacher->name] : null,
            'examinable' => (bool) $subject->examinable,
            'mark_parts' => collect($subject->default_attributes ?? [])
                ->filter(fn ($part) => ! empty($part['name']))
                ->map(fn ($part) => ['name' => (string) $part['name'], 'marks' => (int) ($part['marks'] ?? 0)])->values()->all(),
        ];
    }
}
