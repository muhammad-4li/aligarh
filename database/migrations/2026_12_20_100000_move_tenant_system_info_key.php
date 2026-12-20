<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Schools created by the Invoice Ninja webhook stored their settings under "systemInfo",
 * but the app reads "system_info". Move the old key; settings saved in the app win.
 */
return new class extends Migration
{
    public function up(): void
    {
        $landlord = DB::connection(config('tenancy.database.central_connection'));

        $landlord->table('tenants')->orderBy('id')->each(function ($tenant) use ($landlord) {
            $data = json_decode($tenant->data ?? '', true) ?: [];

            if (! array_key_exists('systemInfo', $data)) {
                return;
            }

            $legacy = is_array($data['systemInfo']) ? $data['systemInfo'] : [];
            $current = is_array($data['system_info'] ?? null) ? $data['system_info'] : [];

            $data['system_info'] = array_merge_recursive_distinct($legacy, $current);
            unset($data['systemInfo']);

            $landlord->table('tenants')->where('id', $tenant->id)->update(['data' => json_encode($data)]);
        });
    }

    public function down(): void
    {
        // Nothing to undo: the old key was never read by the app.
    }
};
