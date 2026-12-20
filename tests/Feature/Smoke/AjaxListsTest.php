<?php

namespace Tests\Feature\Smoke;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/**
 * The legacy list pages load their rows over AJAX (yajra DataTables). These requests
 * are what the jQuery tables call; they must keep returning the same JSON shape.
 */
class AjaxListsTest extends TenantTestCase
{
    /** route path => expected number of rows in the demo school (null = just check the shape) */
    private const LISTS = [
        'students' => 4,
        'teacher' => 1,
        'employee' => 1,
        'guardians' => 2,
        'manage-classes' => 2,
        'vendors' => 1,
        'items' => 1,
        'exam' => 1,
        'academic-sessions' => 1,
        'users' => null,
        'roles' => null,
    ];

    public function test_datatable_endpoints_return_rows(): void
    {
        $this->actingAs($this->developer());
        $failures = [];

        foreach (self::LISTS as $path => $expected) {
            $response = $this->getJson(
                $this->tenantUrl($path) . '?draw=1&start=0&length=25',
                ['X-Requested-With' => 'XMLHttpRequest']
            );

            if ($response->getStatusCode() !== 200) {
                $failures[] = "{$path} → {$response->getStatusCode()} " . ($response->exception?->getMessage() ?? '');
                continue;
            }

            $json = $response->json();
            foreach (['draw', 'recordsTotal', 'recordsFiltered', 'data'] as $key) {
                if (! array_key_exists($key, $json ?? [])) {
                    $failures[] = "{$path} → missing '{$key}'";
                }
            }

            if ($expected !== null && ($json['recordsTotal'] ?? null) != $expected) {
                $failures[] = "{$path} → recordsTotal " . json_encode($json['recordsTotal'] ?? null) . ", expected {$expected}";
            }
        }

        $this->assertSame([], $failures, "AJAX lists failing:\n" . implode("\n", $failures));
    }

    public function test_student_list_returns_the_demo_students(): void
    {
        $this->actingAs($this->developer());

        $rows = $this->getJson($this->tenantUrl('students') . '?draw=1&start=0&length=25',
            ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->json('data');

        $this->assertEqualsCanonicalizing(
            DB::table('students')->pluck('name')->all(),
            collect($rows)->pluck('name')->all()
        );
        $this->assertArrayHasKey('gr_no', $rows[0]);
    }
}
