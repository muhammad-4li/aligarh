<?php

namespace App\Support;

use App\Model\User;
use App\Services\PermissionDependencyService;

/**
 * The permission rules the legacy screens use, in one place for the new API:
 * a permission (named after a legacy route, e.g. "students.index") is granted when
 *   1. the school has that module switched on (System settings → module permissions), and
 *   2. one of the user's roles has the permission.
 * Developers skip the school check, as before.
 */
class Permissions
{
    public function __construct(private PermissionDependencyService $modules) {}

    public function isDeveloper(User $user): bool
    {
        return $user->hasRole('Developer');
    }

    public function allows(User $user, string $permission): bool
    {
        $isDeveloper = $this->isDeveloper($user);

        if (! $isDeveloper && ! $this->modules->isPermissionAllowedForTenant($permission, false)) {
            return false;
        }

        return $user->getAllPermissions()->contains('name', $permission);
    }

    /** Every permission name the user can use in this school (sent to the SPA to show/hide items). */
    public function namesFor(User $user): array
    {
        $names = $user->getAllPermissions()->pluck('name');

        if (! $this->isDeveloper($user)) {
            $allowed = $this->modules->getTenantAllowedPermissionsWithDependencies();
            $names = $names->filter(fn ($name) => in_array($name, $allowed, true));
        }

        return $names->sort()->values()->all();
    }
}
