<?php

namespace App\Http\Controllers\Spa\V1\Attendance;

use App\Http\Controllers\Controller;
use App\Model\AttendanceLeave;
use App\Model\Employee;
use App\Model\Student;
use App\Model\Teacher;
use App\OpenApi\Spa\LeaveInput;
use App\OpenApi\Spa\LeaveListResponse;
use App\OpenApi\Spa\LeaveResponse;
use App\Support\ListQuery;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;
use Symfony\Component\HttpFoundation\Response;

/**
 * Leave for students, teachers and employees. Attendance already taken in the leave's days is linked
 * to it (and unlinked when the dates change or the leave is removed), as the classic screen did.
 * New: two leaves of one person cannot cover the same day.
 */
class LeaveController extends Controller
{
    private const PEOPLE = ['student' => Student::class, 'teacher' => Teacher::class, 'employee' => Employee::class];

    #[OA\Operation\Get(path: '/attendance/leaves', operationId: 'listLeaves', summary: 'Leave, newest first', tags: ['Attendance'])]
    #[OA\Parameter\Query(name: 'search', description: "Person's name or the remarks", schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'filter[type]', schema: new OA\Schema(type: 'string', enum: ['student', 'teacher', 'employee']))]
    #[OA\Parameter\Query(name: 'filter[when]', description: 'current: covers today; upcoming: starts after today; past: ended before today', schema: new OA\Schema(type: 'string', enum: ['current', 'upcoming', 'past']))]
    #[OA\Parameter\Query(name: 'sort', schema: new OA\Schema(type: 'string', enum: ['from_date', '-from_date']))]
    #[OA\Parameter\Query(name: 'filter[class_id]', description: 'Students of this class', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'filter[from]', description: 'Leave with a day on or after this date', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'filter[to]', description: 'Leave with a day on or before this date', schema: new OA\Schema(type: 'string', format: 'date'))]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'per_page', schema: new OA\Schema(type: 'integer', maximum: 100))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(LeaveListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): JsonResponse
    {
        $today = now()->toDateString();
        $query = AttendanceLeave::query()->with('person');

        $term = trim((string) $request->query('search', ''));
        if ($term !== '') {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $query->where(fn (Builder $inner) => $inner->where('remarks', 'like', $like)
                ->orWhereHasMorph('person', array_values(self::PEOPLE), fn (Builder $person) => $person->where('name', 'like', $like)));
        }
        match ($request->input('filter.when')) {
            'current' => $query->where('from_date', '<=', $today)->where('to_date', '>=', $today),
            'upcoming' => $query->where('from_date', '>', $today),
            'past' => $query->where('to_date', '<', $today),
            default => null,
        };

        // Older rows may hold the class name (App\Model\Student) instead of "student".
        $type = $request->input('filter.type');
        if (isset(self::PEOPLE[$type])) {
            $query->whereIn('person_type', [$type, self::PEOPLE[$type]]);
        }

        $filters = ListQuery::filters($request);
        if (ctype_digit($filters['class_id'] ?? '')) {
            $query->whereIn('person_type', ['student', Student::class])
                ->whereIn('person_id', Student::query()->where('class_id', (int) $filters['class_id'])->select('id'));
        }
        // Any leave with a day in the period, not only those that start in it.
        ListQuery::applyDates($query, ['from' => $filters['from'] ?? null], 'to_date');
        ListQuery::applyDates($query, ['to' => $filters['to'] ?? null], 'from_date');

        $page = ListQuery::for($request)
            ->sortable(['from_date' => 'from_date'])
            ->defaultSort('-from_date')
            ->paginate($query->orderByDesc('id'));

        return response()->json([
            'data' => collect($page->items())->map(fn (AttendanceLeave $leave) => $this->toApi($leave))->values(),
            'meta' => [
                'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(),
                'total' => $page->total(), 'from' => $page->firstItem(), 'to' => $page->lastItem(), 'path' => $page->path(),
            ],
        ]);
    }

    #[OA\Operation\Post(path: '/attendance/leaves', operationId: 'addLeave', summary: 'Add a leave', tags: ['Attendance'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(LeaveInput::class))]
    #[OA\Response(response: 201, description: 'Added', content: new OA\Schema\Ref(LeaveResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:student,teacher,employee'],
            'person_id' => ['required', 'integer'],
            ...$this->dateRules(),
        ]);
        $person = $this->person($data['type'], (int) $data['person_id']);
        $this->checkOverlap($person, $data['from_date'], $data['to_date']);

        $leave = DB::transaction(function () use ($data, $person) {
            $leave = new AttendanceLeave(['from_date' => $data['from_date'], 'to_date' => $data['to_date'], 'remarks' => trim($data['remarks'])]);
            $leave->person()->associate($person);
            $leave->save();
            $this->link($person, $data['from_date'], $data['to_date'], $leave->id);

            return $leave;
        });

        return response()->json(['data' => $this->toApi($leave->load('person'))], Response::HTTP_CREATED);
    }

    #[OA\Operation\Put(path: '/attendance/leaves/{id}', operationId: 'updateLeave', summary: 'Change the dates or remarks', description: '`type` and `person_id` are ignored.', tags: ['Attendance'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(LeaveInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(LeaveResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, int $id): JsonResponse
    {
        $leave = AttendanceLeave::query()->with('person')->findOrFail($id);
        $data = $request->validate($this->dateRules());
        $person = $leave->person ?? abort(404);
        $this->checkOverlap($person, $data['from_date'], $data['to_date'], $leave->id);

        DB::transaction(function () use ($leave, $data, $person) {
            $this->link($person, $leave->from_date, $leave->to_date, null, $leave->id);
            $leave->update(['from_date' => $data['from_date'], 'to_date' => $data['to_date'], 'remarks' => trim($data['remarks'])]);
            $this->link($person, $data['from_date'], $data['to_date'], $leave->id);
        });

        return response()->json(['data' => $this->toApi($leave->refresh()->load('person'))]);
    }

    #[OA\Operation\Delete(path: '/attendance/leaves/{id}', operationId: 'deleteLeave', summary: 'Remove a leave', description: 'Attendance marks in its days stay; they are no longer shown as leave.', tags: ['Attendance'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 204, description: 'Removed')]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function destroy(int $id): Response
    {
        $leave = AttendanceLeave::query()->with('person')->findOrFail($id);

        DB::transaction(function () use ($leave) {
            if ($leave->person) {
                $this->link($leave->person, $leave->from_date, $leave->to_date, null, $leave->id);
            }
            $leave->delete();
        });

        return response()->noContent();
    }

    private function dateRules(): array
    {
        return [
            'from_date' => ['required', 'date_format:Y-m-d'],
            'to_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:from_date'],
            'remarks' => ['required', 'string', 'max:2000'],
        ];
    }

    private function person(string $type, int $id): Model
    {
        $query = (self::PEOPLE[$type])::query();
        if ($type === 'employee') {
            $query->notDeveloper();
        }

        return $query->find($id) ?? throw ValidationException::withMessages(['person_id' => 'Choose who the leave is for.']);
    }

    private function checkOverlap(Model $person, string $from, string $to, ?int $except = null): void
    {
        $clash = AttendanceLeave::query()
            ->whereIn('person_type', [$person->getMorphClass(), $person::class])
            ->where('person_id', $person->getKey())
            ->when($except, fn ($query) => $query->whereKeyNot($except))
            ->where('from_date', '<=', $to)
            ->where('to_date', '>=', $from)
            ->first();

        if ($clash) {
            throw ValidationException::withMessages(['from_date' => sprintf(
                '%s already has leave from %s to %s. Change that leave instead.',
                $person->name,
                Carbon::parse($clash->from_date)->format('j M Y'),
                Carbon::parse($clash->to_date)->format('j M Y'),
            )]);
        }
    }

    /** Points attendance in the days at the leave (or, with $leaveId null, unlinks what pointed at $only). */
    private function link(Model $person, string $from, string $to, ?int $leaveId, ?int $only = null): void
    {
        $person->attendances()
            ->whereBetween('date', [$from, $to])
            ->when($only, fn ($query) => $query->where('leave_id', $only))
            ->update(['leave_id' => $leaveId]);
    }

    private function toApi(AttendanceLeave $leave): array
    {
        $person = $leave->person;
        $type = strtolower(class_basename($leave->person_type));

        return [
            'id' => $leave->id,
            'type' => $type,
            'person' => [
                'id' => (int) $leave->person_id,
                'name' => $person?->name ?? 'Removed',
                'detail' => match ($type) {
                    'student' => $person?->gr_no ?: null,
                    'teacher' => $person?->subject ?: null,
                    default => $person?->role ?: null,
                },
            ],
            'from_date' => $leave->from_date,
            'to_date' => $leave->to_date,
            'days' => (int) Carbon::parse($leave->from_date)->diffInDays(Carbon::parse($leave->to_date)) + 1,
            'remarks' => $leave->remarks ?: null,
        ];
    }
}
