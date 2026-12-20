<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/**
 * Library books and the notice board. Demo: book 1 Oxford English Grammar (5 copies at 850);
 * notice 1 "Parent-teacher meeting" until 27 Oct 2025. Today is 20 Oct 2025.
 */
class LibraryNoticeApiTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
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

    public function test_books_are_listed_added_and_changed_as_the_classic_screen_saves_them(): void
    {
        $this->getJson($this->url('books?search=oxford'))->assertOk()->assertJsonPath('data.0.rate', '850.00')->assertJsonPath('copies', 5);

        $book = ['title' => 'Urdu Qaida', 'author' => 'Feroz Sons', 'edition' => '2nd', 'publisher' => 'Feroz Sons', 'description' => 'For Class 1', 'qty' => 12, 'rate' => 150];
        $this->post($this->tenantUrl('library/add'), $book)->assertRedirect();
        $classic = (array) $this->db()->table('books')->latest('id')->first(['title', 'author', 'edition', 'publisher', 'description', 'qty', 'rate', 'created_by']);
        $id = $this->postJson($this->url('books'), $book)->assertCreated()->assertJsonPath('data.qty', 12)->json('data.id');
        $this->assertSame($classic, (array) $this->db()->table('books')->where('id', $id)->first(['title', 'author', 'edition', 'publisher', 'description', 'qty', 'rate', 'created_by']));

        $this->putJson($this->url("books/{$id}"), ['title' => 'Urdu Qaida', 'qty' => 10])->assertOk()->assertJsonPath('data.rate', null)->assertJsonPath('data.qty', 10);
        $this->putJson($this->url("books/{$id}"), ['title' => '', 'qty' => -1])->assertUnprocessable()->assertJsonValidationErrors(['title', 'qty']);
    }

    public function test_notices_are_put_up_listed_and_taken_down(): void
    {
        $this->db()->table('notice_boards')->insert(['title' => 'Sports day', 'notice' => 'Held on 1 Oct.', 'till_date' => '2025-10-01', 'user_id' => 1]);

        $this->postJson($this->url('notices'), ['title' => 'Winter uniform', 'notice' => 'From 1 November.', 'till_date' => '2025-10-25'])
            ->assertCreated()->assertJsonPath('data.running', true)->assertJsonPath('data.posted_by', 'developer');
        $this->postJson($this->url('notices'), ['title' => 'Old', 'notice' => 'x', 'till_date' => '2025-10-19'])->assertUnprocessable()->assertJsonValidationErrors('till_date');

        $list = $this->getJson($this->url('notices'))->assertOk()->json('data');
        $this->assertSame(['Winter uniform', 'Parent-teacher meeting', 'Sports day'], array_column($list, 'title'));
        $this->assertFalse($list[2]['running']);
        $this->getJson($this->url('notices?filter[status]=ended'))->assertOk()->assertJsonCount(1, 'data');

        $this->deleteJson($this->url('notices/1'))->assertNoContent();
        $this->assertNull($this->db()->table('notice_boards')->find(1));
    }

    public function test_each_step_needs_its_permission(): void
    {
        $this->actingAs($this->userWithPermissions(['noticeboard.index', 'library.index']));
        $this->getJson($this->url('notices'))->assertOk();
        $this->getJson($this->url('books'))->assertOk();
        $this->deleteJson($this->url('notices/1'))->assertForbidden();
        $this->postJson($this->url('books'), ['title' => 'X', 'qty' => 1])->assertForbidden();
    }
}
