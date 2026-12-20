<?php

namespace Tests\Feature\Spa;

use App\Jobs\SendMsgJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TenantTestCase;

/**
 * Messages, message logs and notifications. Demo: Class 1 has Ali Tariq (guardian Tariq Mehmood, 03111111111)
 * and Hamza Hussain (guardian Nadia Hussain, 03222222222); teacher Ayesha Siddiqui (03001234567).
 */
class MessageApiTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        $this->actingAs($this->developer());
    }

    private function url(string $path): string
    {
        return $this->tenantUrl('spa-api/v1/' . $path);
    }

    private function db()
    {
        return DB::connection('tenant');
    }

    private function turnOnSms(): void
    {
        $this->db()->table('notifications_settings')->where('name', 'send_msg')->update(['sms' => 1]);
    }

    /** @return list<array{0: ?string, 1: ?string, 2: string}> email, phone and message of each queued message */
    private function queued(): array
    {
        return Queue::pushed(SendMsgJob::class)->map(fn (SendMsgJob $job) => [$job->email, $job->sms_number, $job->message])->sortBy(fn ($row) => $row[1])->values()->all();
    }

    public function test_setup_and_preview_fill_in_each_persons_details(): void
    {
        $this->getJson($this->url('messages/setup'))->assertOk()->assertJsonPath('data.channels.sms', false)->assertJsonPath('data.tokens.students.0', 'student_name');

        $this->postJson($this->url('messages/preview'), ['audience' => 'students', 'class_id' => 1, 'message' => 'Dear parent, {student_name} of {class_name} has a test on Monday.'])
            ->assertOk()->assertJsonPath('data.recipients', 2)->assertJsonPath('data.without_contact', 0)
            ->assertJsonPath('data.sample', ['name' => 'Ali Tariq', 'message' => 'Dear parent, Ali Tariq of Class 1 has a test on Monday.']);
        $this->postJson($this->url('messages/preview'), ['audience' => 'students', 'message' => 'x'])->assertUnprocessable()->assertJsonValidationErrors('class_id');
        Queue::assertNothingPushed();
    }

    public function test_sending_queues_the_same_messages_as_the_classic_screen(): void
    {
        $this->turnOnSms();
        $message = 'Dear {guardian_name}, school is closed on Friday.';

        $this->post($this->tenantUrl('msg-notifications/messsage-send'), ['type' => 'guardians', 'selected_guardian_id' => 'all', 'message' => $message])->assertRedirect();
        $classic = $this->queued();
        Queue::fake();

        $this->postJson($this->url('messages'), ['audience' => 'guardians', 'message' => $message])->assertStatus(202)->assertJsonPath('data.queued', 2);
        $this->assertSame($classic, $this->queued());
        $this->assertSame([null, '03111111111', 'Dear Tariq Mehmood, school is closed on Friday.'], $classic[0]);

        Queue::fake();
        $this->postJson($this->url('messages'), ['audience' => 'teachers', 'person_id' => 1, 'message' => 'Dear {teacher_name}, see you at 8.'])->assertStatus(202);
        $this->assertSame([['ayesha@demo.test', '03001234567', 'Dear Ayesha Siddiqui, see you at 8.']], $this->queued());
    }

    public function test_only_studying_students_and_people_with_contact_details_are_messaged(): void
    {
        $this->turnOnSms();
        $this->db()->table('students')->where('id', 3)->update(['active' => 0]);
        $this->db()->table('guardians')->where('id', 1)->update(['phone' => null]);

        $this->postJson($this->url('messages/preview'), ['audience' => 'students', 'class_id' => 1, 'message' => 'Hi'])
            ->assertOk()->assertJsonPath('data.recipients', 0)->assertJsonPath('data.without_contact', 1);
        $this->postJson($this->url('messages'), ['audience' => 'students', 'class_id' => 1, 'message' => 'Hi'])->assertUnprocessable()->assertJsonValidationErrors('audience');
        Queue::assertNothingPushed();
    }

    public function test_nothing_is_sent_while_no_channel_is_on_or_without_permission(): void
    {
        $this->postJson($this->url('messages'), ['audience' => 'guardians', 'message' => 'Hi'])->assertUnprocessable()->assertJsonValidationErrors('message');

        $this->turnOnSms();
        $this->actingAs($this->userWithPermissions(['msg-notifications.index']));
        $this->postJson($this->url('messages/preview'), ['audience' => 'guardians', 'message' => 'Hi'])->assertOk();
        $this->postJson($this->url('messages'), ['audience' => 'guardians', 'message' => 'Hi'])->assertForbidden();
        Queue::assertNothingPushed();
    }

    public function test_logs_and_my_notifications(): void
    {
        $this->db()->table('notifications_log')->insert([
            ['type' => 'sms', 'message' => 'Hi', 'phone' => '03111111111', 'status_code' => 200, 'response' => json_encode(['message' => 'SMS sent']), 'created_by' => 1, 'created_at' => '2025-10-20 10:00:00'],
            ['type' => 'sms', 'message' => 'Hi', 'phone' => '03222222222', 'status_code' => 400, 'response' => json_encode(['Invalid number']), 'created_by' => 1, 'created_at' => '2025-10-20 10:01:00'],
        ]);
        $this->getJson($this->url('message-logs?filter[status]=failed'))->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.to', '03222222222')->assertJsonPath('data.0.sent', false)->assertJsonPath('data.0.detail', 'Invalid number');
        $this->getJson($this->url('message-logs'))->assertOk()->assertJsonCount(2, 'data');

        $this->db()->table('sms_log')->insert(['phone_info' => json_encode([['send_to' => 'guardians', 'id' => 1, 'no' => '3111111111', 'name' => 'Tariq Mehmood']]), 'message' => 'Fee reminder', 'api_response' => '{}', 'total_price' => 1, 'created_by' => 1, 'created_at' => '2025-10-01 09:00:00']);
        $this->getJson($this->url('sms-history?filter[from]=2025-10-01&filter[to]=2025-10-31'))->assertOk()
            ->assertJsonPath('data.0.recipients', ['Tariq Mehmood'])->assertJsonPath('data.0.cost', 1);
        $this->getJson($this->url('sms-history?filter[from]=2025-10-02'))->assertOk()->assertJsonCount(0, 'data');

        $me = $this->developer()->id;
        $this->db()->table('notifications')->insert([
            ['notification' => 'Mine', 'link' => '/students', 'is_read' => 0, 'user_id' => $me],
            ['notification' => 'Someone else', 'link' => '/x', 'is_read' => 0, 'user_id' => $me + 1000],
        ]);
        $id = $this->getJson($this->url('notifications'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('unread', 1)->json('data.0.id');
        $this->postJson($this->url("notifications/{$id}/read"))->assertNoContent();
        $this->getJson($this->url('notifications'))->assertJsonPath('unread', 0)->assertJsonPath('data.0.read', true);
        $other = $this->db()->table('notifications')->where('notification', 'Someone else')->value('id');
        $this->postJson($this->url("notifications/{$other}/read"))->assertNotFound();
    }
}
