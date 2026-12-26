<?php

namespace Tests;

use App\Model\Landloard\Tenant;
use App\Model\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Base class for tests that run inside a tenant (school).
 *
 * The first test in a run builds a fresh landlord database and one tenant ("demo")
 * with its own database, migrated and seeded exactly like production. Every test
 * then runs inside a transaction on the tenant connection, which is rolled back
 * afterwards, so tests never see each other's data.
 *
 * Requests go to the tenant's domain (http://demo.aligarh.test/...), so the real
 * tenancy middleware (InitializeTenancyByDomain, PreventAccessFromCentralDomains,
 * tenant.active) runs on every request.
 */
abstract class TenantTestCase extends TestCase
{
    public const TENANT_ID = 'demo';
    public const TENANT_DOMAIN = 'demo.aligarh.test';

    /** Fixed "now" for every tenant test, inside the demo academic session (Apr 2025 – Mar 2026). */
    public const NOW = '2025-10-20 09:00:00';

    private static bool $prepared = false;

    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse(self::NOW));
        CarbonImmutable::setTestNow(CarbonImmutable::parse(self::NOW));
        $this->beforeApplicationDestroyed(function () {
            Carbon::setTestNow();
            CarbonImmutable::setTestNow();
        });

        if (! self::$prepared) {
            $this->prepareDatabases();
            self::$prepared = true;
        }

        $this->tenant = Tenant::findOrFail(self::TENANT_ID);
        tenancy()->initialize($this->tenant);

        // Uploaded files go to a throwaway disk; their rows in `files` are rolled back below.
        Storage::fake('files');

        // Roll back everything a test writes, in the tenant DB and in the landlord DB
        // (for example a test that deactivates the school).
        $connections = [DB::connection('tenant'), DB::connection('mysql_landlord')];
        foreach ($connections as $connection) {
            $connection->beginTransaction();
        }

        $this->beforeApplicationDestroyed(function () use ($connections) {
            foreach ($connections as $connection) {
                $connection->rollBack();
            }
            tenancy()->end();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** Build the landlord DB, the demo tenant and its DB once per test run. */
    private function prepareDatabases(): void
    {
        $landlord = config('database.connections.mysql_landlord.database');
        $tenantDb = config('tenancy.database.prefix') . self::TENANT_ID;

        // Connect without a database name, because the databases may not exist yet.
        $config = config('database.connections.mysql_landlord');
        $server = new \PDO(
            sprintf('mysql:host=%s;port=%s', $config['host'], $config['port']),
            $config['username'],
            $config['password']
        );

        foreach ([$landlord, $tenantDb] as $database) {
            $server->exec("DROP DATABASE IF EXISTS `{$database}`");
            $server->exec("CREATE DATABASE `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }
        DB::purge('mysql_landlord');

        Artisan::call('migrate', ['--force' => true]);

        $tenant = Tenant::create([
            'id' => self::TENANT_ID,
            'name' => 'Demo School',
            'active' => 1,
            // The app reads `system_info` (see LoadTenantSystemConfig, PermissionDependencyService).
            'system_info' => config('systemInfo'),
        ]);
        $tenant->domains()->create([
            'domain' => self::TENANT_DOMAIN,
            'config' => json_encode(['tenancy_db_name' => null]),
        ]);

        Artisan::call('tenants:migrate', ['--tenants' => [self::TENANT_ID], '--force' => true]);
        Artisan::call('tenants:seed', ['--tenants' => [self::TENANT_ID], '--force' => true]);
        Artisan::call('tenants:seed', [
            '--tenants' => [self::TENANT_ID],
            '--class' => \Database\Seeders\DemoSchoolSeeder::class,
            '--force' => true,
        ]);
    }

    /** Absolute URL on the tenant domain. */
    protected function tenantUrl(string $path = '/'): string
    {
        return 'http://' . self::TENANT_DOMAIN . '/' . ltrim($path, '/');
    }

    /** The seeded "developer" user (role Developer, all permissions). */
    protected function developer(): User
    {
        return User::where('name', 'developer')->firstOrFail();
    }

    /** The seeded "admin" user (role Admin, all permissions). */
    protected function admin(): User
    {
        return User::where('name', 'admin')->firstOrFail();
    }

    /**
     * Create an active staff user with a fresh role that has exactly the given permissions.
     *
     * @param  array<int, string>  $permissions
     */
    protected function userWithPermissions(array $permissions = [], array $attributes = []): User
    {
        $role = Role::create(['name' => 'Test role ' . uniqid(), 'guard_name' => 'web']);
        $role->syncPermissions(
            collect($permissions)->map(fn ($name) => Permission::findOrCreate($name, 'web'))
        );

        $user = User::create(array_merge([
            'name' => 'tester' . uniqid(),
            'email' => uniqid() . '@example.test',
            'password' => Hash::make('secret123'),
            'user_type' => 'employee',
            'active' => 1,
            'academic_session' => 1,
            'allow_session' => ['1'],
            'settings' => ['skin_config' => ['nav_collapse' => '']],
        ], $attributes));

        $user->assignRole($role);

        return $user;
    }
}
