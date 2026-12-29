<?php

namespace App\Http\Controllers\Spa\V1\Timetable;

use Illuminate\Support\Facades\DB;
use App\OpenApi\Spa\CopyTimetableInput;
use App\OpenApi\Spa\CopyResultResponse;
use App\Http\Controllers\Controller;
use App\Model\Classe;
use App\Model\Routine;
use App\Model\Section;
use App\Model\Subject;
use App\Model\Teacher;
use App\OpenApi\Spa\PeriodInput;
use App\OpenApi\Spa\PeriodResponse;
use App\OpenApi\Spa\TeacherTimetableResponse;
use App\OpenApi\Spa\TimetableResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;
use Symfony\Component\HttpFoundation\Response;

/**
 * The weekly timetable (the classic "routines"). Each period belongs to a section on one weekday.
 * Times are sent and returned as 24-hour "HH:MM"; they are stored as the classic screen writes them
 * ("8:00 AM"), so both screens keep working until the classic one is removed.
 * New rules (D20): a period must end after it starts, the subject must be one of the class's subjects,
 * and a section's periods and a teacher's periods on one day cannot overlap.
 */
class TimetableController extends Controller
{
    public const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    #[OA\Operation\Get(path: '/timetable', operationId: 'classTimetable', summary: "A class's week, section by section", tags: ['Timetable'])]
    #[OA\Parameter\Query(name: 'class_id', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'section_id', description: 'Only this section', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(TimetableResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function show(Request $request): JsonResponse
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')],
            'section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')->where('class_id', $request->integer('class_id'))],
        ]);
        $class = Classe::query()->findOrFail($data['class_id']);
        $sections = Section::query()->where('class_id', $class->id)
            ->when($data['section_id'] ?? null, fn ($query, $id) => $query->whereKey($id))
            ->orderBy('name')->get(['id', 'name']);
        $periods = $this->periods(fn ($query) => $query->whereIn('routines.section_id', $sections->modelKeys() ?: [0]))->groupBy('section_id');

        $subjects = Subject::query()->where('class_id', $class->id)->with('Teacher:id,name')->orderBy('name')->get(['id', 'name', 'teacher_id']);

        return response()->json(['data' => [
            'class' => ['id' => $class->id, 'name' => $class->name],
            'subjects' => $subjects->map(fn (Subject $subject) => [
                'id' => $subject->id,
                'name' => $subject->name,
                'teacher' => $subject->Teacher ? ['id' => $subject->Teacher->id, 'name' => $subject->Teacher->name] : null,
            ])->values(),
            'sections' => $sections->map(fn (Section $section) => [
                'id' => $section->id,
                'name' => $section->name,
                'periods' => $periods->get($section->id, collect())->map(fn ($period) => $this->toApi($period, false))->values(),
            ])->values(),
        ]]);
    }

    #[OA\Operation\Get(path: '/timetable/teachers/{id}', operationId: 'teacherTimetable', summary: "A teacher's week across classes", tags: ['Timetable'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(TeacherTimetableResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function teacher(int $id): JsonResponse
    {
        $teacher = Teacher::query()->findOrFail($id, ['id', 'name']);

        return response()->json(['data' => [
            'teacher' => ['id' => $teacher->id, 'name' => $teacher->name],
            'periods' => $this->periods(fn ($query) => $query->where('routines.teacher_id', $teacher->id))
                ->map(fn ($period) => $this->toApi($period, true))->values(),
        ]]);
    }

    #[OA\Operation\Post(path: '/timetable/periods', operationId: 'addPeriod', summary: 'Add a period', tags: ['Timetable'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(PeriodInput::class))]
    #[OA\Response(response: 201, description: 'Added', content: new OA\Schema\Ref(PeriodResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $routine = new Routine();
        $routine->created_by = $request->user()->id;
        $this->fill($routine, $this->validated($request));
        $routine->save();

        return response()->json(['data' => $this->find($routine->id)], Response::HTTP_CREATED);
    }

    #[OA\Operation\Put(path: '/timetable/periods/{id}', operationId: 'updatePeriod', summary: 'Change a period', tags: ['Timetable'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(PeriodInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(PeriodResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, int $id): JsonResponse
    {
        $routine = Routine::query()->findOrFail($id);
        $routine->updated_by = $request->user()->id;
        $this->fill($routine, $this->validated($request, $routine->id));
        $routine->save();

        return response()->json(['data' => $this->find($routine->id)]);
    }

    #[OA\Operation\Delete(path: '/timetable/periods/{id}', operationId: 'deletePeriod', summary: 'Remove a period', tags: ['Timetable'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 204, description: 'Removed')]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function destroy(int $id): Response
    {
        Routine::query()->findOrFail($id)->delete();

        return response()->noContent();
    }

    #[OA\Operation\Post(path: '/timetable/copy', operationId: 'copyTimetable', summary: "Copy a section's week to another section", description: 'Subjects and times only: the teachers are left empty, because they teach the first section at those times. In another class a period goes to the subject with the same name. Periods that overlap one already there are skipped.', tags: ['Timetable'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(CopyTimetableInput::class))]
    #[OA\Response(response: 201, description: 'Copied', content: new OA\Schema\Ref(CopyResultResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function copy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from_section_id' => ['required', 'integer', 'different:to_section_id', Rule::exists('sections', 'id')],
            'to_section_id' => ['required', 'integer', Rule::exists('sections', 'id')],
        ], ['from_section_id.different' => 'Choose another section to copy to.']);

        $result = DB::transaction(function () use ($data, $request) {
            $to = Section::query()->lockForUpdate()->findOrFail($data['to_section_id']);
            $periods = $this->periods(fn ($query) => $query->where('routines.section_id', $data['from_section_id']));
            if ($periods->isEmpty()) {
                throw ValidationException::withMessages(['from_section_id' => 'This section has no periods to copy.']);
            }
            $there = $this->periods(fn ($query) => $query->where('routines.section_id', $to->id));
            $subjects = Subject::query()->where('class_id', $to->class_id)->pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [mb_strtolower(trim((string) $name)) => $id]);
            $made = 0;
            $skipped = [];
            foreach ($periods as $period) {
                $name = $period->subject_name ?? 'Removed subject';
                $when = $period->from && $period->to ? "{$period->day} {$this->label($period->from)}" : $period->day;
                $subject = $subjects->get(mb_strtolower(trim($name)));
                $clash = $there->first(fn ($other) => $other->day === $period->day && $other->from < $period->to && $other->to > $period->from);
                if ($subject === null || $clash !== null || ! $period->from || ! $period->to) {
                    $skipped[] = "{$when}, {$name}: " . match (true) {
                        $subject === null => 'the class has no such subject.',
                        $clash !== null => "{$clash->subject_name} is there already.",
                        default => 'its time cannot be read.',
                    };
                    continue;
                }
                $routine = new Routine();
                $routine->created_by = $request->user()->id;
                $this->fill($routine, ['class_id' => $to->class_id, 'section_id' => $to->id, 'subject_id' => $subject, 'teacher_id' => null, 'day' => $period->day, 'from_time' => $period->from, 'to_time' => $period->to]);
                $routine->save();
                $made++;
            }

            return ['made' => $made, 'skipped' => $skipped];
        });

        return response()->json(['data' => $result], 201);
    }

    private function validated(Request $request, ?int $except = null): array
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')],
            'section_id' => ['required', 'integer', Rule::exists('sections', 'id')->where('class_id', $request->integer('class_id'))],
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('class_id', $request->integer('class_id'))],
            'teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')],
            'day' => ['required', Rule::in(self::DAYS)],
            'from_time' => ['required', 'date_format:H:i'],
            'to_time' => ['required', 'date_format:H:i', 'after:from_time'],
        ], [
            'section_id.exists' => 'Choose a section of this class.',
            'subject_id.exists' => 'Choose one of the subjects of this class.',
            'to_time.after' => 'The period must end after it starts.',
        ]);

        $sameDay = $this->periods(fn ($query) => $query->where('routines.day', $data['day'])->when($except, fn ($q) => $q->where('routines.id', '!=', $except)));
        $overlaps = fn ($period) => $period->from < $data['to_time'] && $period->to > $data['from_time'];

        if ($clash = $sameDay->where('section_id', $data['section_id'])->first($overlaps)) {
            throw ValidationException::withMessages(['from_time' => "This section already has {$clash->subject_name} from {$this->label($clash->from)} to {$this->label($clash->to)} on {$data['day']}."]);
        }
        if (! empty($data['teacher_id']) && $clash = $sameDay->where('teacher_id', $data['teacher_id'])->first($overlaps)) {
            throw ValidationException::withMessages(['teacher_id' => "{$clash->teacher_name} is teaching {$clash->class_name} {$clash->section_name} from {$this->label($clash->from)} to {$this->label($clash->to)} on {$data['day']}."]);
        }

        return $data;
    }

    private function fill(Routine $routine, array $data): void
    {
        $routine->class_id = $data['class_id'];
        $routine->section_id = $data['section_id'];
        $routine->subject_id = $data['subject_id'];
        $routine->teacher_id = $data['teacher_id'] ?? 0;
        $routine->day = $data['day'];
        $routine->from_time = $this->label($data['from_time']);
        $routine->to_time = $this->label($data['to_time']);
    }

    private function find(int $id): array
    {
        return $this->toApi($this->periods(fn ($query) => $query->where('routines.id', $id))->firstOrFail(), true);
    }

    /** Periods with names, sorted by day and start time. Times come back as HH:MM in ->from and ->to. */
    private function periods(callable $scope): Collection
    {
        $query = Routine::query()
            ->leftJoin('subjects', 'subjects.id', '=', 'routines.subject_id')
            ->leftJoin('teachers', 'teachers.id', '=', 'routines.teacher_id')
            ->leftJoin('classes', 'classes.id', '=', 'routines.class_id')
            ->leftJoin('sections', 'sections.id', '=', 'routines.section_id')
            ->select('routines.*', 'subjects.name as subject_name', 'teachers.name as teacher_name', 'classes.name as class_name', 'sections.name as section_name');
        $scope($query);

        return $query->get()
            ->each(function ($period) {
                $period->day = $period->day === 'Thrusday' ? 'Thursday' : $period->day;
                $period->from = $this->time($period->from_time);
                $period->to = $this->time($period->to_time);
            })
            ->sortBy(fn ($period) => sprintf('%d %s', array_flip(self::DAYS)[$period->day] ?? 9, $period->from ?? '99:99'))
            ->values();
    }

    private function toApi(Routine $period, bool $withClass): array
    {
        return [
            'id' => $period->id,
            'day' => $period->day,
            'from_time' => $period->from,
            'to_time' => $period->to,
            'subject' => ['id' => (int) $period->subject_id, 'name' => $period->subject_name ?? 'Removed subject'],
            'teacher' => $period->teacher_id && $period->teacher_name ? ['id' => (int) $period->teacher_id, 'name' => $period->teacher_name] : null,
            ...($withClass ? [
                'class' => ['id' => (int) $period->class_id, 'name' => $period->class_name ?? ''],
                'section' => ['id' => (int) $period->section_id, 'name' => $period->section_name ?? ''],
            ] : []),
        ];
    }

    /** "8:00 AM", "08:00" or "8:00 am" → "08:00"; null when it cannot be read. */
    private function time(?string $value): ?string
    {
        $value = trim((string) $value);
        foreach (['g:i A', 'h:i A', 'H:i', 'G:i', 'H:i:s'] as $format) {
            try {
                $parsed = Carbon::createFromFormat('!' . $format, strtoupper($value));
            } catch (\Throwable) {
                continue;
            }
            if ($parsed->format($format) === strtoupper($value)) {
                return $parsed->format('H:i');
            }
        }

        return null;
    }

    /** "13:05" → "1:05 PM", the way the classic screen stores times. */
    private function label(string $time): string
    {
        return Carbon::createFromFormat('!H:i', $time)->format('g:i A');
    }
}
