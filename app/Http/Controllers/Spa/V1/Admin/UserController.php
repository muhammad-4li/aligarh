<?php

namespace App\Http\Controllers\Spa\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Spa\V1\Finance\PagedJson;
use App\Model\AcademicSession;
use App\Model\Employee;
use App\Model\Role;
use App\Model\Teacher;
use App\Model\User;
use App\OpenApi\Spa\StaffUserInput;
use App\OpenApi\Spa\StaffUserListResponse;
use App\OpenApi\Spa\StaffUserOptionsResponse;
use App\OpenApi\Spa\StaffUserResponse;
use App\OpenApi\Spa\StaffUserUpdateInput;
use App\Support\ListQuery;
use App\Support\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;

/**
 * Sign-ins for teachers and employees (D33). Each sign-in belongs to one teacher or employee, has
 * one role (never Developer) and the sessions it may open; the session it opens first is the newest
 * of those. The developer account is never listed or changed here. A password is changed only by
 * someone with the "update password" permission, and nobody can switch off their own sign-in.
 */
class UserController extends Controller
{
    use PagedJson;

    #[OA\Operation\Get(path: '/users', operationId: 'listUsers', summary: 'Staff sign-ins', tags: ['Administration'])]
    #[OA\Parameter\Query(name: 'search', description: 'Sign-in name or email', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'sort', schema: new OA\Schema(type: 'string', enum: ['name', '-name']))]
    #[OA\Parameter\Query(name: 'filter[type]', schema: new OA\Schema(type: 'string', enum: ['teacher', 'employee']))]
    #[OA\Parameter\Query(name: 'filter[active]', schema: new OA\Schema(type: 'string', enum: ['0', '1']))]
    #[OA\Parameter\Query(name: 'filter[role_id]', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter\Query(name: 'filter[session_id]', description: 'May open this academic session', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter\Query(name: 'page', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StaffUserListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(Request $request): JsonResponse
    {
        $role = $request->input('filter.role_id');
        $query = User::query()->notDeveloper()->staff()->with('roles:id,name')
            ->when($role, fn ($q) => $q->whereHas('roles', fn ($inner) => $inner->whereKey((int) $role)));
        $session = ListQuery::filters($request)['session_id'] ?? '';
        if (ctype_digit($session)) {
            // Saved as text (["1"]); numbers are allowed for too.
            $query->where(fn ($inner) => $inner->whereJsonContains('allow_session', $session)->orWhereJsonContains('allow_session', (int) $session));
        }
        $request->query->set('filter', array_diff_key((array) $request->query('filter', []), ['role_id' => true]));
        $page = ListQuery::for($request)->searchable('users.name', 'users.email')->sortable(['name' => 'users.name'])
            ->filterable(['type' => 'users.user_type', 'active' => 'users.active'])->defaultSort('name')->paginate($query);

        $people = $this->people(collect($page->items()));

        return $this->pageJson($page, fn (User $user) => $this->toApi($user, $people));
    }

    #[OA\Operation\Get(path: '/users/options', operationId: 'userOptions', summary: 'Roles, sessions and staff without a sign-in, for the user form', tags: ['Administration'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(StaffUserOptionsResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function options(): JsonResponse
    {
        $taken = User::query()->staff()->get(['user_type', 'foreign_id'])->groupBy('user_type')->map(fn ($rows) => $rows->pluck('foreign_id')->map(fn ($id) => (int) $id)->all());

        return response()->json(['data' => [
            'roles' => Role::query()->notDeveloper()->orderBy('name')->get(['id', 'name'])->map(fn (Role $role) => ['id' => $role->id, 'name' => $role->name])->values(),
            'sessions' => AcademicSession::query()->orderBy('start')->get()->map(fn (AcademicSession $session) => ['id' => $session->id, 'title' => $session->title])->values(),
            'teachers' => Teacher::query()->whereNotIn('id', $taken['teacher'] ?? [])->orderBy('name')->get(['id', 'name', 'email'])->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'email' => $t->email])->values(),
            'employees' => Employee::query()->notDeveloper()->whereNotIn('id', $taken['employee'] ?? [])->orderBy('name')->get(['id', 'name', 'email'])->map(fn ($e) => ['id' => $e->id, 'name' => $e->name, 'email' => $e->email])->values(),
        ]]);
    }

    #[OA\Operation\Post(path: '/users', operationId: 'addUser', summary: 'Give a teacher or employee a sign-in', tags: ['Administration'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(StaffUserInput::class))]
    #[OA\Response(response: 201, description: 'Saved', content: new OA\Schema\Ref(StaffUserResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:teacher,employee'],
            'person_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255', 'regex:/^\S+$/', 'unique:users,name'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'max:255', 'confirmed'],
        ] + $this->accessRules(), [
            'name.unique' => 'This sign-in name is taken.', 'name.regex' => 'Use one word with no spaces, e.g. ayesha.', 'email.unique' => 'This email already has a sign-in.',
            'password.confirmed' => 'The two passwords are not the same.',
        ] + $this->accessMessages());

        $person = $data['type'] === 'teacher' ? Teacher::query()->find($data['person_id']) : Employee::query()->notDeveloper()->find($data['person_id']);
        if (! $person) {
            throw ValidationException::withMessages(['person_id' => 'Choose the teacher or employee.']);
        }
        if (User::query()->where(['user_type' => $data['type'], 'foreign_id' => $person->id])->exists()) {
            throw ValidationException::withMessages(['person_id' => "{$person->name} already has a sign-in."]);
        }

        $user = DB::transaction(function () use ($data, $person) {
            $user = new User();
            $user->forceFill([
                'name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password']),
                'active' => $data['active'] ? 1 : 0, 'allow_session' => array_map('strval', $data['allow_session']),
                'academic_session' => $this->newest($data['allow_session']),
                'foreign_id' => $person->id, 'contact_no' => $person->phone, 'user_type' => $data['type'],
            ])->save();
            $user->syncRoles([Role::query()->findOrFail($data['role_id'])->name]);
            $person->forceFill(['user_id' => $user->id])->save();

            return $user;
        });

        return response()->json(['data' => $this->toApi($user->load('roles:id,name'), $this->people(collect([$user])))], 201);
    }

    #[OA\Operation\Put(path: '/users/{id}', operationId: 'updateUser', summary: 'Change a sign-in: on or off, role, sessions and password', tags: ['Administration'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(StaffUserUpdateInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(StaffUserResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, int $id): JsonResponse
    {
        $user = User::query()->notDeveloper()->staff()->findOrFail($id);
        $data = $request->validate($this->accessRules() + [
            'password' => ['nullable', 'string', 'min:6', 'max:255', 'confirmed'],
        ], $this->accessMessages() + ['password.confirmed' => 'The two passwords are not the same.']);

        if (! empty($data['password']) && ! app(Permissions::class)->allows($request->user(), 'users.update.update_password')) {
            throw ValidationException::withMessages(['password' => 'You may not change passwords.']);
        }
        if ($user->id === $request->user()->id && ! $data['active']) {
            throw ValidationException::withMessages(['active' => 'You cannot switch off your own sign-in.']);
        }

        DB::transaction(function () use ($user, $data) {
            $user->forceFill([
                'active' => $data['active'] ? 1 : 0,
                'allow_session' => array_map('strval', $data['allow_session']),
                'academic_session' => $this->newest($data['allow_session']),
            ] + (! empty($data['password']) ? ['password' => Hash::make($data['password'])] : []))->save();
            $user->syncRoles([Role::query()->findOrFail($data['role_id'])->name]);
        });

        return response()->json(['data' => $this->toApi($user->load('roles:id,name'), $this->people(collect([$user])))]);
    }

    private function accessRules(): array
    {
        return [
            'active' => ['required', 'boolean'],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->whereNot('id', 1)],
            'allow_session' => ['required', 'array', 'min:1'],
            'allow_session.*' => ['integer', Rule::exists('academic_sessions', 'id')],
        ];
    }

    private function accessMessages(): array
    {
        return ['role_id.exists' => 'Choose a role.', 'allow_session.required' => 'Tick at least one session.', 'allow_session.min' => 'Tick at least one session.'];
    }

    /** The newest (latest starting) of the given sessions, opened first after signing in. */
    private function newest(array $sessionIds): int
    {
        return (int) AcademicSession::query()->whereIn('id', $sessionIds)->orderByDesc('start')->value('id');
    }

    /** Names of the teachers and employees behind these sign-ins. */
    private function people($users): array
    {
        $ids = fn (string $type) => $users->where('user_type', $type)->pluck('foreign_id')->filter()->all();

        return [
            'teacher' => Teacher::query()->whereIn('id', $ids('teacher'))->pluck('name', 'id')->all(),
            'employee' => Employee::query()->whereIn('id', $ids('employee'))->pluck('name', 'id')->all(),
        ];
    }

    private function toApi(User $user, array $people): array
    {
        $role = $user->roles->first();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'type' => $user->user_type,
            'person' => $user->foreign_id && isset($people[$user->user_type][$user->foreign_id])
                ? ['id' => (int) $user->foreign_id, 'name' => $people[$user->user_type][$user->foreign_id]] : null,
            'role' => $role ? ['id' => $role->id, 'name' => $role->name] : null,
            'active' => (bool) $user->active,
            'allow_session' => array_values(array_map('intval', (array) $user->allow_session)),
        ];
    }
}
