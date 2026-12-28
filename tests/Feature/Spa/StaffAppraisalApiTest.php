<?php

namespace Tests\Feature\Spa;

use App\Model\StaffAppraisal;
use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/** Appraisals. Demo: teacher 1 is Ayesha Siddiqui; employee 1 stands for the Developer account; the tests add employee 2. Today is 20 Oct 2025. */
class StaffAppraisalApiTest extends TenantTestCase
{
    private const TEACHER = ['teaching' => 4, 'class_control' => 5, 'planning' => 3, 'teamwork' => 4, 'punctuality' => 5];

    private const EMPLOYEE = ['quality' => 4, 'responsibility' => 4, 'teamwork' => 4, 'conduct' => 5, 'punctuality' => 3];

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('employees')->insert(['id' => 2, 'name' => 'Rabia Noor', 'religion' => 'Islam', 'gender' => 'Female', 'role' => 'Librarian', 'salary' => 1, 'img_dir' => '', 'img_url' => '', 'phone' => '0300', 'date_of_joining' => '2021-03-15', 'created_by' => 1]);
    }

    private function url(string $path = ''): string
    {
        return $this->tenantUrl('spa-api/v1/staff-appraisals' . $path);
    }

    private function add(array $change = [])
    {
        return $this->postJson($this->url(), $change + ['kind' => 'teacher', 'person_id' => 1, 'date' => '2025-10-01', 'ratings' => self::TEACHER, 'comment' => ' Clear lessons. ']);
    }

    public function test_an_appraisal_is_added_changed_and_removed(): void
    {
        $user = $this->userWithPermissions(['staff-appraisals.make']);
        $this->actingAs($user);
        $id = $this->add()->assertCreated()->assertJsonPath('data.average', 4.2)->assertJsonPath('data.comment', 'Clear lessons.')->assertJsonPath('data.by', $user->name)->json('data.id');
        $this->assertDatabaseHas('staff_appraisals', ['id' => $id, 'person_type' => 'teacher', 'person_id' => 1, 'academic_session_id' => 1, 'created_by' => $user->id], 'tenant');

        $this->getJson($this->url('?kind=teacher&person_id=1'))->assertOk()->assertJsonPath('data.person.name', 'Ayesha Siddiqui')->assertJsonPath('data.own', false)
            ->assertJsonCount(5, 'data.points')->assertJsonPath('data.points.1.label', 'Class control')->assertJsonPath('data.appraisals.0.ratings.planning', 3);

        $this->putJson($this->url("/{$id}"), ['date' => '2025-10-01', 'ratings' => ['planning' => 5] + self::TEACHER, 'comment' => null])->assertOk()
            ->assertJsonPath('data.ratings.planning', 5)->assertJsonPath('data.comment', null);
        $this->assertSame($user->id, StaffAppraisal::find($id)->updated_by);

        $this->deleteJson($this->url("/{$id}"))->assertNoContent();
        $this->assertNull(StaffAppraisal::find($id));
    }

    public function test_employees_have_their_own_points_and_the_developer_account_is_left_out(): void
    {
        $this->actingAs($this->userWithPermissions(['staff-appraisals.make']));
        $this->add(['kind' => 'employee', 'person_id' => 2, 'ratings' => self::EMPLOYEE])->assertCreated();
        $this->add(['kind' => 'employee', 'person_id' => 2, 'date' => '2025-10-02'])->assertUnprocessable()->assertJsonValidationErrors(['ratings', 'ratings.conduct']);
        $this->add(['kind' => 'employee', 'person_id' => 1, 'ratings' => self::EMPLOYEE])->assertNotFound();
        $this->getJson($this->url('?kind=employee&person_id=1'))->assertNotFound();
        $this->getJson($this->url('?kind=student&person_id=1'))->assertUnprocessable()->assertJsonValidationErrors('kind');
    }

    public function test_every_point_a_day_of_the_session_and_one_a_day(): void
    {
        $this->actingAs($this->userWithPermissions(['staff-appraisals.make']));
        $this->add(['ratings' => ['teaching' => 6] + self::TEACHER])->assertUnprocessable()->assertJsonValidationErrors('ratings.teaching');
        $this->add(['ratings' => ['teaching' => 4]])->assertUnprocessable()->assertJsonValidationErrors('ratings.planning');
        $this->add(['date' => '2025-10-21'])->assertUnprocessable()->assertJsonValidationErrors(['date' => 'The date cannot be in the future.']);
        $this->add(['date' => '2025-03-31'])->assertUnprocessable()->assertJsonValidationErrors(['date' => 'Choose a day in the academic session']);

        $first = $this->add()->assertCreated()->json('data.id');
        $this->add()->assertUnprocessable()->assertJsonValidationErrors(['date' => 'There is already an appraisal on this day.']);
        $this->add(['date' => '2025-10-02'])->assertCreated();
        $this->putJson($this->url("/{$first}"), ['date' => '2025-10-02', 'ratings' => self::TEACHER])->assertUnprocessable()->assertJsonValidationErrors('date');
    }

    public function test_nobody_appraises_themselves(): void
    {
        $this->actingAs($this->userWithPermissions(['staff-appraisals.make']));
        $id = $this->add()->json('data.id');

        $this->actingAs($this->userWithPermissions(['staff-appraisals.make'], ['user_type' => 'teacher', 'foreign_id' => 1]));
        $this->getJson($this->url('?kind=teacher&person_id=1'))->assertOk()->assertJsonPath('data.own', true);
        $this->add(['date' => '2025-10-03'])->assertForbidden();
        $this->putJson($this->url("/{$id}"), ['date' => '2025-10-01', 'ratings' => self::TEACHER])->assertForbidden();
        $this->deleteJson($this->url("/{$id}"))->assertForbidden();
        $this->assertSame(1, StaffAppraisal::count());

        // Employee 1 shares the number but is someone else.
        $this->add(['kind' => 'employee', 'person_id' => 2, 'ratings' => self::EMPLOYEE])->assertCreated();
    }

    public function test_only_with_the_permission_and_in_the_same_session(): void
    {
        $this->actingAs($this->userWithPermissions(['staff-performance.index']));
        $this->getJson($this->url('?kind=teacher&person_id=1'))->assertForbidden();
        $this->add()->assertForbidden();

        $this->actingAs($this->userWithPermissions(['staff-appraisals.make']));
        $id = $this->add()->json('data.id');
        StaffAppraisal::query()->whereKey($id)->update(['academic_session_id' => 99]);
        $this->deleteJson($this->url("/{$id}"))->assertNotFound();
        $this->getJson($this->url('?kind=teacher&person_id=1'))->assertOk()->assertJsonCount(0, 'data.appraisals');
    }
}
