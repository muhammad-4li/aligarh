<?php

namespace Tests\Feature\Spa;

use App\Model\Quiz;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
        $quiz = ['title' => 'Tables 2 to 5', 'date' => '2025-10-15', 'class_id' => 1, 'section_id' => 1, 'subject_id' => 1, 'teacher_id' => 1, 'total_marks' => 20];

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
        $this->actingAs($user)->putJson($this->url("quizzes/{$id}"), [...$quiz, 'class_id' => 2, 'section_id' => null, 'subject_id' => 4])->assertStatus(422)->assertJsonValidationErrors('class_id');
        $this->actingAs($user)->putJson($this->url("quizzes/{$id}"), [...$quiz, 'title' => 'Tables 2 to 6'])->assertOk()->assertJsonPath('data.title', 'Tables 2 to 6');

        $this->actingAs($user)->getJson($this->url('quizzes?search=tables'))->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.marked', 2);
        $this->actingAs($user)->deleteJson($this->url("quizzes/{$id}"))->assertNoContent();
        $this->assertDatabaseMissing('quiz_result', ['quiz_id' => $id], 'tenant');
    }

    /** Demo: subjects 1 to 3 are Class 1's (English, Mathematics, Urdu), 4 to 6 are Class 2's. */
    public function test_a_quiz_names_a_subject_of_its_class(): void
    {
        $user = $this->userWithPermissions(['quizzes.index', 'quizzes.create', 'quizzes.edit']);
        $quiz = ['title' => 'Tables 2 to 5', 'date' => '2025-10-15', 'class_id' => 1, 'total_marks' => 20];

        $this->actingAs($user)->postJson($this->url('quizzes'), $quiz)->assertStatus(422)->assertJsonValidationErrors('subject_id');
        $this->actingAs($user)->postJson($this->url('quizzes'), [...$quiz, 'subject_id' => 4])->assertStatus(422)->assertJsonValidationErrors('subject_id');
        $id = $this->actingAs($user)->postJson($this->url('quizzes'), [...$quiz, 'subject_id' => 2])
            ->assertCreated()->assertJsonPath('data.subject.name', 'Mathematics')->json('data.id');
        $this->actingAs($user)->putJson($this->url("quizzes/{$id}"), $quiz)->assertStatus(422)->assertJsonValidationErrors('subject_id');

        // A class without subjects has none to choose.
        DB::table('subjects')->where('class_id', 2)->delete();
        $this->actingAs($user)->postJson($this->url('quizzes'), [...$quiz, 'class_id' => 2])->assertCreated()->assertJsonPath('data.subject', null);
    }

    public function test_an_old_quiz_can_be_given_a_subject_after_its_marks_are_entered(): void
    {
        $user = $this->userWithPermissions(['quizzes.index', 'quizzes.edit']);
        $id = (string) Str::uuid();
        $quiz = ['title' => 'Old quiz', 'date' => '2025-10-15', 'class_id' => 1, 'total_marks' => 20];
        DB::table('quizzes')->insert(['id' => $id, 'academic_session_id' => 1] + $quiz);
        DB::table('quiz_result')->insert(['id' => (string) Str::uuid(), 'quiz_id' => $id, 'student_id' => 1, 'obtain_marks' => '12', 'present' => 1]);

        $this->actingAs($user)->putJson($this->url("quizzes/{$id}"), $quiz)->assertOk()->assertJsonPath('data.subject', null);
        $this->actingAs($user)->putJson($this->url("quizzes/{$id}"), [...$quiz, 'subject_id' => 2])->assertOk()->assertJsonPath('data.subject.id', 2);

        // The classic form does not know subjects: it keeps them, unless it moves the quiz to another class.
        $this->actingAs($user);
        Quiz::query()->findOrFail($id)->update(['title' => 'Renamed']);
        $this->assertSame(2, (int) Quiz::query()->findOrFail($id)->subject_id);
        Quiz::query()->findOrFail($id)->update(['class_id' => 2]);
        $this->assertNull(Quiz::query()->findOrFail($id)->subject_id);
    }

    public function test_the_subject_list_can_include_subjects_without_exams(): void
    {
        DB::table('subjects')->where('id', 3)->update(['examinable' => 0]);
        $this->actingAs($this->userWithPermissions())->getJson($this->url('lookups/subjects?class_id=1'))->assertOk()->assertJsonCount(2, 'data');
        $this->getJson($this->url('lookups/subjects?class_id=1&all=1'))->assertOk()->assertJsonCount(3, 'data');
    }
}
