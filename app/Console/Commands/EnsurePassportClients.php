<?php

namespace App\Console\Commands;

use App\Model\Landloard\Tenant;
use Illuminate\Console\Command;
use Laravel\Passport\ClientRepository;

/**
 * Makes sure every school has the Passport "personal access" client that the
 * Guardian and TMS mobile apps need to log in (tokens are stored per school).
 * Safe to run any number of times.
 */
class EnsurePassportClients extends Command
{
    protected $signature = 'tenants:passport-clients {--tenants=* : Only these school (tenant) ids}';

    protected $description = 'Create the mobile-app login (Passport personal access) client in every school that lacks one';

    public function handle(ClientRepository $clients): int
    {
        $tenantIds = $this->option('tenants') ?: Tenant::pluck('id')->all();

        tenancy()->runForMultiple($tenantIds, function ($tenant) use ($clients) {
            if (static::ensureClient($clients)) {
                $this->info("{$tenant->id}: created");
            } else {
                $this->line("{$tenant->id}: already present");
            }
        });

        return self::SUCCESS;
    }

    /** @return bool true when a client was created */
    public static function ensureClient(ClientRepository $clients): bool
    {
        try {
            $clients->personalAccessClient(config('auth.guards.api.provider'));

            return false;
        } catch (\RuntimeException) {
            $clients->createPersonalAccessGrantClient('Aligarh Mobile Apps', config('auth.guards.api.provider'));

            return true;
        }
    }
}
