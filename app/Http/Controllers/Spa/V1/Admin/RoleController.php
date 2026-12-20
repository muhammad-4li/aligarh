<?php

namespace App\Http\Controllers\Spa\V1\Admin;

use App\Http\Controllers\Controller;
use App\Model\Role;
use App\OpenApi\Spa\PermissionCatalogueResponse;
use App\OpenApi\Spa\RoleInput;
use App\OpenApi\Spa\RoleListResponse;
use App\OpenApi\Spa\RoleResponse;
use App\Services\PermissionDependencyService;
use App\Support\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenApi\Spec as OA;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles and what each may do (D33). Saving a role also grants what each ticked permission needs to
 * work (its dependencies), as the classic screen does. Only permissions of modules the school has
 * switched on can be given; developers see and give every one. The Developer role is never listed
 * or changed here, and only a developer may copy one role's permissions to every role.
 */
class RoleController extends Controller
{
    public function __construct(private PermissionDependencyService $dependencies, private Permissions $permissions) {}

    #[OA\Operation\Get(path: '/roles', operationId: 'listRoles', summary: 'Roles with how many people have each', tags: ['Administration'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(RoleListResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function index(): JsonResponse
    {
        $roles = Role::query()->notDeveloper()->withCount(['users', 'permissions'])->orderBy('name')->get();

        return response()->json(['data' => $roles->map(fn (Role $role) => [
            'id' => $role->id, 'name' => $role->name, 'users' => (int) $role->users_count, 'permissions' => (int) $role->permissions_count,
            'created_on' => $role->created_at?->toDateString(),
        ])->values()]);
    }

    #[OA\Operation\Get(path: '/roles/permissions', operationId: 'permissionCatalogue', summary: 'Every permission that can be given, by module, with what each needs', tags: ['Administration'])]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(PermissionCatalogueResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    public function catalogue(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->groups($request)]);
    }

    #[OA\Operation\Get(path: '/roles/{id}', operationId: 'showRole', summary: 'One role with its permissions', tags: ['Administration'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'OK', content: new OA\Schema\Ref(RoleResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id): JsonResponse
    {
        $role = Role::query()->notDeveloper()->withCount('users')->findOrFail($id);

        return response()->json(['data' => $this->toApi($role)]);
    }

    #[OA\Operation\Post(path: '/roles', operationId: 'addRole', summary: 'Add a role', tags: ['Administration'])]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(RoleInput::class))]
    #[OA\Response(response: 201, description: 'Saved', content: new OA\Schema\Ref(RoleResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:125', 'unique:roles,name'],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string'],
        ], ['name.unique' => 'There is already a role with this name.']);
        $names = $this->resolve($request, $data['permissions']);

        $role = DB::transaction(function () use ($data, $names) {
            $role = Role::query()->create(['name' => $data['name'], 'guard_name' => 'web']);
            $role->syncPermissions($names);

            return $role;
        });

        return response()->json(['data' => $this->toApi($role->loadCount('users'))], 201);
    }

    #[OA\Operation\Put(path: '/roles/{id}', operationId: 'updateRole', summary: "Change a role's permissions", description: 'apply_to_all_roles (developers only) gives every role except Developer the same permissions.', tags: ['Administration'])]
    #[OA\Parameter\Path(name: 'id', schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\Schema\Ref(RoleInput::class))]
    #[OA\Response(response: 200, description: 'Saved', content: new OA\Schema\Ref(RoleResponse::class))]
    #[OA\Response(response: 403, ref: '#/components/responses/Forbidden')]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, ref: '#/components/responses/ValidationFailed')]
    public function update(Request $request, int $id): JsonResponse
    {
        $role = Role::query()->notDeveloper()->findOrFail($id);
        $data = $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string'],
            'apply_to_all_roles' => ['sometimes', 'boolean'],
        ]);
        $all = (bool) ($data['apply_to_all_roles'] ?? false);
        if ($all && ! $this->permissions->isDeveloper($request->user())) {
            throw ValidationException::withMessages(['apply_to_all_roles' => 'Only a developer may give every role the same permissions.']);
        }
        $names = $this->resolve($request, $data['permissions']);

        DB::transaction(function () use ($role, $names, $all) {
            foreach ($all ? Role::query()->notDeveloper()->get() : [$role] as $target) {
                $target->syncPermissions($names);
            }
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json(['data' => $this->toApi($role->fresh()->loadCount('users'))]);
    }

    /** The ticked permissions plus what they need, checked against the list this user may give. */
    private function resolve(Request $request, array $ticked): array
    {
        $allowed = collect($this->groups($request))->flatMap(fn (array $group) => array_column($group['permissions'], 'name'))->all();
        $unknown = array_values(array_diff($ticked, $allowed));
        if ($unknown) {
            throw ValidationException::withMessages(['permissions' => 'These cannot be given here: ' . implode(', ', array_slice($unknown, 0, 5)) . '.']);
        }
        $names = $ticked;
        foreach ($ticked as $name) {
            array_push($names, ...$this->dependencies->getAllDependencies($name));
        }
        $names = array_values(array_unique($names));

        return DB::table('permissions')->where('guard_name', 'web')->whereIn('name', $names)->pluck('name')->all();
    }

    /** Modules and their permissions this user may give, with labels and dependencies. */
    private function groups(Request $request): array
    {
        $config = $this->dependencies->filterPermissionsByTenant(config('permission.permissions', []), $this->permissions->isDeveloper($request->user()));
        $existing = DB::table('permissions')->where('guard_name', 'web')->pluck('name')->flip();
        $groups = [];
        foreach ($config as $group => $items) {
            $permissions = [];
            foreach ($items as $name => $item) {
                if (! is_string($name) || ! $existing->has($name)) {
                    continue;
                }
                $permissions[] = [
                    'name' => $name,
                    'label' => is_array($item) ? ($item['label'] ?? $name) : (string) $item,
                    'needs' => array_values(array_filter(is_array($item) ? ($item['dependencies'] ?? []) : [], fn ($dep) => $dep !== $name)),
                ];
            }
            if ($permissions) {
                $groups[] = ['module' => (string) $group, 'permissions' => $permissions];
            }
        }

        return $groups;
    }

    private function toApi(Role $role): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'users' => (int) ($role->users_count ?? 0),
            'permissions' => $role->permissions()->pluck('name')->sort()->values(),
        ];
    }
}
