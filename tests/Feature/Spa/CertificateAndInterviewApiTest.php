<?php

namespace Tests\Feature\Spa;

use App\Support\SafeHtml;
use Tests\TenantTestCase;

/** Certificates and the parent interview (demo student 1 is Ali Tariq, a boy). */
class CertificateAndInterviewApiTest extends TenantTestCase
{
    private function as(array $permissions)
    {
        return $this->actingAs($this->userWithPermissions($permissions));
    }

    public function test_templates_are_filled_in_for_the_student(): void
    {
        $response = $this->as(['students.certificate.create'])->getJson($this->tenantUrl('spa-api/v1/students/1/certificate-templates'))
            ->assertOk()
            ->assertJsonPath('data.0.key', 'transfer_certificate')
            ->assertJsonPath('data.0.title', 'Transfer certificate');

        $html = $response->json('data.0.html');
        $this->assertStringContainsString('Ali Tariq', $html);
        $this->assertStringNotContainsString('{{name}}', $html);
        $this->assertStringContainsString('S/O', $response->json('data.1.html'));

        $this->as(['students.certificate.get'])->getJson($this->tenantUrl('spa-api/v1/students/1/certificate-templates'))->assertForbidden();
    }

    public function test_saving_a_certificate_removes_scripts_but_keeps_formatting(): void
    {
        $user = $this->userWithPermissions(['students.certificate.create', 'students.certificate.get']);
        $id = $this->actingAs($user)->postJson($this->tenantUrl('spa-api/v1/students/1/certificates'), [
            'title' => 'Character certificate',
            'html' => '<p style="text-align:center"><strong>Good</strong> <a href="javascript:alert(1)" onclick="x()">boy</a></p><script>alert(1)</script><img src="x" onerror="alert(1)">',
        ])->assertCreated()->json('data.id');

        $html = $this->actingAs($user)->getJson($this->tenantUrl("spa-api/v1/certificates/{$id}"))
            ->assertOk()->assertJsonPath('data.student.name', 'Ali Tariq')->json('data.html');
        $this->assertStringContainsString('<strong>Good</strong>', $html);
        $this->assertStringContainsString('text-align:center', $html);
        $this->assertStringNotContainsString('script', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('javascript', $html);

        $this->actingAs($user)->putJson($this->tenantUrl("spa-api/v1/certificates/{$id}"), ['title' => 'Character certificate', 'html' => '<p> </p>'])
            ->assertStatus(422)->assertJsonValidationErrors('html');
    }

    public function test_safe_html_keeps_tables(): void
    {
        $clean = SafeHtml::clean('<table border="1" cellpadding="1"><tbody><tr><td colspan="2" style="width:50%">G.R. No.</td></tr></tbody></table><iframe src="https://x"></iframe><custom>text</custom>');
        $this->assertStringContainsString('<td colspan="2" style="width:50%">G.R. No.</td>', $clean);
        $this->assertStringNotContainsString('iframe', $clean);
        $this->assertStringContainsString('text', $clean);
        $this->assertStringNotContainsString('<custom>', $clean);
    }

    public function test_parent_interview_starts_with_the_school_questions_and_saves(): void
    {
        $this->as(['students.interview.get'])->getJson($this->tenantUrl('spa-api/v1/students/1/interview'))
            ->assertOk()
            ->assertJsonPath('data.saved', false)
            ->assertJsonPath('data.questions_montessori.1.q', 'Can the child wash his hands and face unaided?')
            ->assertJsonPath('data.questions_montessori.0.a', '');

        $user = $this->userWithPermissions(['students.interview.get', 'students.interview.update.create']);
        $this->actingAs($user)->putJson($this->tenantUrl('spa-api/v1/students/1/interview'), [
            'father_qualification' => 'Graduate',
            'family_structure' => 'Join',
            'monthly_income' => 90000,
            'boys' => 1, 'girls' => 1,
            'questions' => [['q' => 'Any medical history of the child', 'a' => 'None']],
            'questions_montessori' => [['q' => 'Is the child toilet trained?', 'a' => 'Yes']],
            'remarks' => 'Friendly family',
        ])->assertOk()
            ->assertJsonPath('data.saved', true)
            ->assertJsonPath('data.father_qualification', 'Graduate')
            ->assertJsonPath('data.mother_qualification', null)
            ->assertJsonPath('data.girls', 1)
            ->assertJsonPath('data.questions.0.a', 'None');

        $this->actingAs($user)->putJson($this->tenantUrl('spa-api/v1/students/1/interview'), ['boys' => 1, 'girls' => 0, 'father_qualification' => 'PhD'])
            ->assertStatus(422)->assertJsonValidationErrors('father_qualification');

        $this->as(['students.interview.get'])->putJson($this->tenantUrl('spa-api/v1/students/1/interview'), ['boys' => 0, 'girls' => 0])->assertForbidden();
    }
}
