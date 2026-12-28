<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/**
 * Teachers' monthly ratings. Demo: today is 20 Oct 2025; Class 1 section A has Ali Tariq (1) and
 * Hamza Hussain (3), Class 2 has Sara (2) and Zainab (4); the session runs Apr 2025 to Mar 2026.
 */
class StudentReviewApiTest extends TenantTestCase
{
    private const RATINGS = ['participation' => 4, 'homework' => 3, 'behaviour' => 5, 'effort' => 4, 'punctuality' => 5];

    private function url(string $query = ''): string
    {
        return $this->tenantUrl('spa-api/v1/student-reviews' . $query);
    }

    private function save(array $reviews, array $extra = [])
    {
        return $this->putJson($this->url(), ['month' => '2025-10', 'class_id' => 1, 'reviews' => $reviews, ...$extra]);
    }

    public function test_a_class_is_rated_changed_and_cleared(): void
    {
        $user = $this->userWithPermissions(['student-reviews.make']);
        $this->actingAs($user)->getJson($this->url('?month=2025-10&class_id=1&section_id=1'))
            ->assertOk()->assertJsonCount(2, 'data.students')->assertJsonCount(5, 'data.points')
            ->assertJsonPath('data.students.0.name', 'Ali Tariq')->assertJsonPath('data.students.0.ratings', null);

        $this->save([['student_id' => 1, 'ratings' => self::RATINGS, 'comment' => ' Joins in well. ']])->assertOk()
            ->assertJsonPath('data.students.0.ratings', self::RATINGS)
            ->assertJsonPath('data.students.0.comment', 'Joins in well.')
            ->assertJsonPath('data.students.1.ratings', null);
        $this->assertDatabaseHas('student_reviews', ['student_id' => 1, 'month' => '2025-10-01', 'section_id' => 1, 'academic_session_id' => 1, 'created_by' => $user->id], 'tenant');

        // Saving again changes the same review; another month has its own.
        $this->save([['student_id' => 1, 'ratings' => [...self::RATINGS, 'homework' => 5], 'comment' => null]])->assertOk()->assertJsonPath('data.students.0.ratings.homework', 5);
        $this->save([['student_id' => 1, 'ratings' => self::RATINGS]], ['month' => '2025-09'])->assertOk();
        $this->assertSame(2, DB::table('student_reviews')->where('student_id', 1)->count());

        $this->save([['student_id' => 1, 'ratings' => null]])->assertOk()->assertJsonPath('data.students.0.ratings', null);
        $this->assertSame(1, DB::table('student_reviews')->where('student_id', 1)->count());
    }

    public function test_ratings_are_checked(): void
    {
        $this->actingAs($this->userWithPermissions(['student-reviews.make']));

        $this->save([['student_id' => 1, 'ratings' => [...self::RATINGS, 'effort' => 6]]])->assertStatus(422)->assertJsonValidationErrors('reviews.0.ratings.effort');
        $this->save([['student_id' => 1, 'ratings' => ['effort' => 3]]])->assertStatus(422)->assertJsonValidationErrors('reviews.0.ratings.homework');
        $this->save([['student_id' => 1, 'ratings' => null, 'comment' => 'Good']])->assertStatus(422)->assertJsonValidationErrors('reviews.0.ratings');
        $this->save([['student_id' => 2, 'ratings' => self::RATINGS]])->assertStatus(422)->assertJsonValidationErrors('reviews.0.student_id');
        $this->save([['student_id' => 1, 'ratings' => self::RATINGS]], ['section_id' => 2])->assertStatus(422)->assertJsonValidationErrors('section_id');
        $this->assertSame(0, DB::table('student_reviews')->count());
    }

    public function test_only_months_of_the_session_that_have_begun(): void
    {
        $this->actingAs($this->userWithPermissions(['student-reviews.make']));

        foreach (['2025-11', '2025-03', '2026-04', 'October'] as $month) {
            $this->getJson($this->url("?month={$month}&class_id=1"))->assertStatus(422)->assertJsonValidationErrors('month');
        }
        $this->getJson($this->url('?month=2025-04&class_id=1'))->assertOk()->assertJsonCount(2, 'data.students');
    }

    public function test_a_student_who_left_shows_only_until_then(): void
    {
        DB::table('students')->where('id', 3)->update(['active' => 0, 'date_of_leaving' => '2025-09-12']);
        $this->actingAs($this->userWithPermissions(['student-reviews.make']));

        $this->getJson($this->url('?month=2025-09&class_id=1'))->assertOk()->assertJsonCount(2, 'data.students');
        $this->getJson($this->url('?month=2025-10&class_id=1'))->assertOk()->assertJsonCount(1, 'data.students');
    }

    public function test_the_permission_and_the_module_are_needed(): void
    {
        $this->actingAs($this->userWithPermissions(['manage-result.make']))->getJson($this->url('?month=2025-10&class_id=1'))->assertForbidden();
        $this->save([['student_id' => 1, 'ratings' => self::RATINGS]])->assertForbidden();

        $info = $this->tenant->system_info;
        $info['allowed_module_permissions'] = ['students.index'];
        $this->tenant->system_info = $info;
        $this->tenant->save();
        $this->actingAs($this->userWithPermissions(['student-reviews.make']))->getJson($this->url('?month=2025-10&class_id=1'))->assertForbidden();
    }
}
