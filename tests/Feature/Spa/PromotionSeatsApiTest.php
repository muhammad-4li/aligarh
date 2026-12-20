<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/**
 * Promotions into a new session and the seats report. Demo: session 1 (2025-2026); Class 1 section A
 * has Ali Tariq (GR-101) and Hamza Hussain (GR-103); Class 2 section A has Sara and Zainab (with a discount).
 */
class PromotionSeatsApiTest extends TenantTestCase
{
    private int $next;

    protected function setUp(): void
    {
        parent::setUp();
        $this->next = DB::connection('tenant')->table('academic_sessions')->insertGetId(['title' => '2026-2027', 'start' => '2026-04-01', 'end' => '2027-03-31']);
        DB::connection('tenant')->table('users')->update(['allow_session' => json_encode(['1', (string) $this->next])]);
        $this->actingAs($this->developer()->fresh());
    }

    private function url(string $path): string
    {
        return $this->tenantUrl('spa-api/v1/' . $path);
    }

    private function db()
    {
        return DB::connection('tenant');
    }

    public function test_students_move_into_the_new_session_and_keep_their_gr_number(): void
    {
        $query = "promotions/students?from_session=1&from_class=1&to_session={$this->next}";
        $this->getJson($this->url($query))->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Ali Tariq')->assertJsonPath('data.0.moved', false)->assertJsonPath('data.0.section.name', 'A');

        // Ali goes up to Class 2-A; Hamza repeats Class 1-A.
        $this->postJson($this->url('promotions'), ['from_session' => 1, 'to_session' => $this->next, 'from_class' => 1, 'moves' => [
            ['student_id' => 1, 'section_id' => 2], ['student_id' => 3, 'section_id' => 1],
        ]])->assertOk()->assertJsonPath('data.moved', 2);

        $ali = $this->db()->table('students')->find(1);
        $this->assertSame([2, 2, $this->next, 'GR-101'], [(int) $ali->class_id, (int) $ali->section_id, (int) $ali->session_id, $ali->gr_no]);
        $this->assertSame(1, (int) $this->db()->table('students')->where('id', 3)->value('class_id'));
        $this->assertSame([1 => 2, 3 => 1], $this->db()->table('academic_session_history')->where('academic_session_id', $this->next)->orderBy('student_id')->pluck('class_id', 'student_id')->map(fn ($id) => (int) $id)->all());
        // The year before stays as it was.
        $this->assertSame(1, (int) $this->db()->table('academic_session_history')->where(['academic_session_id' => 1, 'student_id' => 1])->value('class_id'));

        $this->postJson($this->url('promotions'), ['from_session' => 1, 'to_session' => $this->next, 'from_class' => 1, 'moves' => [['student_id' => 3, 'section_id' => 1]]])
            ->assertUnprocessable()->assertJsonValidationErrors('moves.0.student_id');
    }

    public function test_the_moves_are_checked(): void
    {
        $this->postJson($this->url('promotions'), ['from_session' => 1, 'to_session' => 1, 'from_class' => 1, 'moves' => [['student_id' => 2, 'section_id' => 1]]])
            ->assertUnprocessable()->assertJsonValidationErrors('to_session');
        $this->postJson($this->url('promotions'), ['from_session' => 1, 'to_session' => $this->next, 'from_class' => 1, 'moves' => [['student_id' => 2, 'section_id' => 1]]])
            ->assertUnprocessable()->assertJsonValidationErrors('moves.0.student_id');
        $this->db()->table('users')->update(['allow_session' => json_encode(['1'])]);
        $this->actingAs($this->developer()->fresh());
        $this->getJson($this->url("promotions/students?from_session=1&from_class=1&to_session={$this->next}"))->assertUnprocessable()->assertJsonValidationErrors('to_session');
    }

    public function test_seats_are_counted_as_on_the_classic_report(): void
    {
        $this->db()->table('students')->where('id', 3)->update(['active' => 0, 'date_of_leaving' => '2025-09-30']);
        $rows = $this->getJson($this->url('reports/seats'))->assertOk()->assertJsonPath('data.session.title', '2025-2026')->json('data.rows');
        $this->assertSame(['studying' => 1, 'vacant' => 29, 'regular' => ['before' => 0, 'admitted' => 1, 'left' => 1, 'now' => 1]], ['studying' => $rows[0]['studying'], 'vacant' => $rows[0]['vacant'], 'regular' => $rows[0]['regular']]);
        $this->assertSame(['before' => 0, 'admitted' => 1, 'left' => 0, 'now' => 1], $rows[1]['discounted']);

        $classic = $this->get($this->tenantUrl('seats-report'))->assertOk()->getContent();
        $this->assertSame($classic, $this->get($this->tenantUrl('print/seats-report'))->assertOk()->getContent());
    }
}
