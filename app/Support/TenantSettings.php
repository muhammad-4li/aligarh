<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Per-school settings stored in the school's own database (table tenant_settings).
 *
 * Each key mirrors a config file (e.g. "feeses" ↔ config/feeses.php): the file holds the
 * defaults, the table holds the school's own values, and apply() puts them into config()
 * when the school is loaded, so existing code that reads config('feeses...') keeps working. Other
 * settings (e.g. "performance") are read by their own class and leave config() alone.
 */
class TenantSettings
{
    /** Config files whose values a school can change. */
    public const KEYS = ['feeses'];

    public function get(string $key, mixed $default = null): mixed
    {
        $value = DB::table('tenant_settings')->where('key', $key)->value('value');

        return $value === null ? $default : json_decode($value, true);
    }

    public function put(string $key, array $value): void
    {
        DB::table('tenant_settings')->updateOrInsert(
            ['key' => $key],
            ['value' => json_encode($value), 'updated_at' => now(), 'created_at' => now()]
        );

        if (in_array($key, self::KEYS, true)) {
            config([$key => $value]);
        }
    }

    /** Load the school's values over the config defaults (called when a school is loaded). */
    public function apply(): void
    {
        try {
            $rows = DB::table('tenant_settings')->whereIn('key', self::KEYS)->pluck('value', 'key');
        } catch (QueryException) {
            return; // the school's database has not been migrated yet: keep the defaults
        }

        foreach ($rows as $key => $value) {
            config([$key => json_decode($value, true)]);
        }
    }
}
