<?php

namespace Tests\Feature\Spa;

use Tests\TenantTestCase;

/** Quizzes. Demo: Class 1 section A has Ali Tariq (1) and Hamza Hussain (3). */
class QuizApiTest extends TenantTestCase
{
    private function url(string $path): string
    {
        return $this->tenantUrl('spa-api/v1/' . $path);
    }

    public function test_quiz_and_its_marks(): void
    {
        $user = $this->userWithPermissions(['quizzes.index', 'quizzes.create', 'quizzes.edit', 'quizzes.delete', 'quizresult.index', 'quizresult.create']);
        $quiz = ['title' => 'Tables 2 to 5', 'date' => '2025-10-15', 'class_id' => 1, 'section_id' => 1, 'teacher_id' => 1, 'total_marks' => 20];

        $id = $this->actingAs($user)->postJson($this->url('quizzes'), $quiz)
            ->assertCreated()->assertJsonPath('data.section.name', 'A')->assertJsonPath('data.total_marks', 20)->json('data.id');
        $this->actingAs($user)->postJson($this->url('quizzes'), [...$quiz, 'date' => '2026-06-01'])->assertStatus(422)->assertJsonValidationErrors('date');
        $this->actingAs($user)->postJson($this->url('quizzes'), [...$quiz, 'section_id' => 2])->assertStatus(422)->assertJsonValidationErrors('section_id');

        $this->actingAs($user)->getJson($this->url("quizzes/{$id}/results"))
            ->assertOk()->assertJsonCount(2, 'data.students')->assertJsonPath('data.students.0.present', null);

        $this->actingAs($user)->putJson($this->url("quizzes/{$id}/results"), ['results' => [
            ['student_id' => 1, 'present' => true, 'marks' => 18.5],
            ['student_id' => 3, 'present' => false, 'marks' => null],
        ]])->assertOk()
            ->assertJsonPath('data.students.0.marks', 18.5)
            ->assertJsonPath('data.students.1.present', false)
            ->assertJsonPath('data.quiz.marked', 2);

        $this->actingAs($user)->putJson($this->url("quizzes/{$id}/results"), ['results' => [['student_id' => 1, 'present' => true, 'marks' => 21]]])
            ->assertStatus(422)->assertJsonValidationErrors('results.0.marks');
        $this->actingAs($user)->putJson($this->url("quizzes/{$id}/results"), ['results' => [['student_id' => 2, 'present' => true, 'marks' => 1]]])
            ->assertStatus(422)->assertJsonValidationErrors('results.0.student_id');

        // The total cannot drop below a mark already given, and the class is fixed once marked.
        $this->actingAs($user)->putJson($this->url("quizzes/{$id}"), [...$quiz, 'total_marks' => 15])->assertStatus(422)->assertJsonValidationErrors('total_marks');
        $this->actingAs($user)->putJson($this->url("quizzes/{$id}"), [...$quiz, 'class_id' => 2, 'section_id' => null])->assertStatus(422)->assertJsonValidationErrors('class_id');
        $this->actingAs($user)->putJson($this->url("quizzes/{$id}"), [...$quiz, 'title' => 'Tables 2 to 6'])->assertOk()->assertJsonPath('data.title', 'Tables 2 to 6');

        $this->actingAs($user)->getJson($this->url('quizzes?search=tables'))->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.marked', 2);
        $this->actingAs($user)->deleteJson($this->url("quizzes/{$id}"))->assertNoContent();
        $this->assertDatabaseMissing('quiz_result', ['quiz_id' => $id], 'tenant');
    }
}
