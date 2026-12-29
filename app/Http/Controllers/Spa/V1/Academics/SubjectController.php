<?php

namespace App\Http\Controllers\Spa\V1\Academics;

use App\OpenApi\Spa\CopySubjectsInput;
use App\OpenApi\Spa\CopyResultResponse;
use App\Http\Controllers\Controller;
use App\Model\Subject;
use App\OpenApi\Spa\SubjectInput;
use App\OpenApi\Spa\SubjectResponse;
use App\OpenApi\Spa\SubjectsResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $teaching = $this->teaching($subjects->pluck('id')->all());

        return response()->json(['data' => $subjects->map(fn ($subject) => $this->toApi($subject) + [
            'periods_per_week' => (int) collect($teaching[$subject->id] ?? [])->sum('periods'),
            'sections' => array_values($teaching[$subject->id] ?? []),
        ])]);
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

    #[OA\Operation\Post(path: '/subjects/copy', operationId: 'copySubjects', summary: 'Copy subjects from another class', description: 'With the book and mark parts, and the subject teacher when asked. A subject the class already has by name is skipped.', tags: ['Academics'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(CopySubjectsInput::class))]
    #[OA\Response(response: 201, description: 'Copied', content: new OA\Schema\Ref(CopyResultResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function copy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from_class_id' => ['required', 'integer', 'different:to_class_id', Rule::exists('classes', 'id')],
            'to_class_id' => ['required', 'integer', Rule::exists('classes', 'id')],
            'subject_ids' => ['required', 'array', 'max:100'],
            'subject_ids.*' => ['integer', 'distinct', Rule::exists('subjects', 'id')->where('class_id', $request->integer('from_class_id'))],
            'teachers' => ['required', 'boolean'],
        ], ['from_class_id.different' => 'Choose another class to copy from.', 'subject_ids.required' => 'Choose at least one subject.']);

        $result = DB::transaction(function () use ($data, $request) {
            $taken = Subject::query()->where('class_id', $data['to_class_id'])->lockForUpdate()->pluck('name')->map(fn ($name) => mb_strtolower(trim((string) $name)))->flip();
            $made = $skipped = [];
            foreach (Subject::query()->whereKey($data['subject_ids'])->orderBy('name')->get() as $subject) {
                if ($taken->has(mb_strtolower(trim((string) $subject->name)))) {
                    $skipped[] = "{$subject->name}: the class already has it.";
                    continue;
                }
                (new Subject)->forceFill([
                    'class_id' => $data['to_class_id'],
                    'name' => $subject->name,
                    'book' => $subject->book,
                    'teacher_id' => $data['teachers'] ? $subject->teacher_id : null,
                    'examinable' => $subject->examinable,
                    'default_attributes' => $subject->default_attributes,
                    'created_by' => $request->user()->id,
                ])->save();
                $made[] = $subject->name;
            }

            return ['made' => count($made), 'skipped' => $skipped];
        });

        return response()->json(['data' => $result], 201);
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

    /**
     * Who teaches each subject in each section, and how many periods a week, from the timetable.
     *
     * @param  list<int>  $ids
     * @return array<int, list<array{section: array{id: int, name: string}, teacher: ?array{id: int, name: string}, periods: int}>>
     */
    private function teaching(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return DB::table('routines')
            ->join('sections', 'sections.id', '=', 'routines.section_id')
            ->leftJoin('teachers', 'teachers.id', '=', 'routines.teacher_id')
            ->whereIn('routines.subject_id', $ids)
            ->groupBy('routines.subject_id', 'routines.section_id', 'sections.name', 'routines.teacher_id', 'teachers.name')
            ->orderBy('sections.name')
            ->get(['routines.subject_id', 'routines.section_id', 'sections.name as section', 'routines.teacher_id', 'teachers.name as teacher', DB::raw('COUNT(*) as periods')])
            ->groupBy('subject_id')
            ->map(fn ($rows) => $rows->map(fn ($row) => [
                'section' => ['id' => (int) $row->section_id, 'name' => (string) $row->section],
                'teacher' => $row->teacher !== null ? ['id' => (int) $row->teacher_id, 'name' => (string) $row->teacher] : null,
                'periods' => (int) $row->periods,
            ])->values()->all())
            ->all();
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
