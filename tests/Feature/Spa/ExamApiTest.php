<?php

namespace Tests\Feature\Spa;

use Tests\TenantTestCase;

/** Exams. Demo: "First Term Exam" (kind Exam) in the 2025-2026 session. */
class ExamApiTest extends TenantTestCase
{
    private function url(string $path): string
    {
        return $this->tenantUrl('spa-api/v1/' . $path);
    }

    public function test_listing_adding_and_changing_exams(): void
    {
        $user = $this->userWithPermissions(['exam.index', 'exam.add', 'exam.edit']);

        $this->actingAs($user)->getJson($this->url('exams'))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'First Term Exam')
            ->assertJsonPath('data.0.kind.name', 'Exam')
            ->assertJsonPath('data.0.start_date', '2025-09-01')
            ->assertJsonPath('data.0.has_results', false)
            ->assertJsonCount(2, 'kinds');

        $exam = ['kind_id' => 1, 'name' => 'First Assessment', 'start_date' => '2025-11-03', 'end_date' => '2025-11-05', 'active' => true];
        $id = $this->actingAs($user)->postJson($this->url('exams'), $exam)
            ->assertCreated()->assertJsonPath('data.kind.name', 'Assessment Test')->assertJsonPath('data.description', null)->json('data.id');

        // One exam of each kind per session; dates inside the session and in order.
        $this->actingAs($user)->postJson($this->url('exams'), [...$exam, 'name' => 'Second'])
            ->assertStatus(422)->assertJsonValidationErrors('kind_id');
        $this->actingAs($user)->putJson($this->url("exams/{$id}"), [...$exam, 'start_date' => '2026-05-01', 'end_date' => '2026-05-02'])
            ->assertStatus(422)->assertJsonValidationErrors('start_date');
        $this->actingAs($user)->putJson($this->url("exams/{$id}"), [...$exam, 'end_date' => '2025-11-01'])
            ->assertStatus(422)->assertJsonValidationErrors('end_date');

        $this->actingAs($user)->putJson($this->url("exams/{$id}"), [...$exam, 'active' => false, 'description' => 'Units 1 to 3'])
            ->assertOk()->assertJsonPath('data.active', false)->assertJsonPath('data.description', 'Units 1 to 3');

        $this->actingAs($this->userWithPermissions(['exam.index']))->postJson($this->url('exams'), $exam)->assertForbidden();
    }
}
