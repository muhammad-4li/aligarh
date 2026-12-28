<?php

namespace App\Services\Performance;

use App\Support\TenantSettings;

/** The school's own weights and limits for the performance reports, over the defaults in config/performance.php. */
class PerformanceSettings
{
    public const KEY = 'performance';

    private ?array $loaded = null;

    public function __construct(private TenantSettings $settings) {}

    public function all(): array
    {
        return $this->loaded ??= array_replace_recursive(config('performance'), $this->settings->get(self::KEY, []));
    }

    /** What the API shows: everything but the inner workings of a teacher's results. */
    public function rules(): array
    {
        return array_diff_key($this->all(), ['teacher_results' => true]);
    }

    /** @param array $values Any of the groups in config/performance.php. */
    public function save(array $values): array
    {
        $this->settings->put(self::KEY, array_replace_recursive($this->settings->get(self::KEY, []), $values));
        $this->loaded = null;

        return $this->all();
    }
}
