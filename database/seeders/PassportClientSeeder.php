<?php

namespace Database\Seeders;

use App\Console\Commands\EnsurePassportClients;
use Illuminate\Database\Seeder;
use Laravel\Passport\ClientRepository;

/** Login client for the Guardian/TMS mobile apps, created in a new school's database. */
class PassportClientSeeder extends Seeder
{
    public function run(ClientRepository $clients): void
    {
        EnsurePassportClients::ensureClient($clients);
    }
}
