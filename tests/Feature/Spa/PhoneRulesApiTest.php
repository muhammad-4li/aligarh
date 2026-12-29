<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Tests\TenantTestCase;

/** The server refuses a wrong phone or ID card number on every form, and finds a phone however it is written. */
class PhoneRulesApiTest extends TenantTestCase
{
    public function test_every_form_refuses_a_number_that_cannot_be_right(): void
    {
        $this->actingAs($this->userWithPermissions(['students.add', 'guardian.add', 'visitors.create', 'teacher.add', 'employee.add', 'vendors.add', 'system-setting.update']));
        $asked = 0;
        foreach (['students', 'guardians', 'enquiries', 'teachers', 'employees', 'vendors'] as $path) {
            $answer = $this->postJson($this->tenantUrl("spa-api/v1/{$path}"), ['phone' => '34534563456']);
            if ($answer->status() === 403) {
                continue;
            }
            $asked++;
            $answer->assertUnprocessable()->assertJsonPath('errors.phone.0', 'Start with 0, e.g. 0300-1234567 or 021-34567890, or with + for another country.');
            $this->postJson($this->tenantUrl("spa-api/v1/{$path}"), ['phone' => '03001234567'])->assertUnprocessable()->assertJsonMissingValidationErrors('phone');
        }
        $this->assertSame(6, $asked, 'A form was not reached: check the permissions of this test.');
        foreach (['teachers', 'employees'] as $path) {
            $this->postJson($this->tenantUrl("spa-api/v1/{$path}"), ['id_card' => '42101-12'])->assertJsonValidationErrors('id_card');
            $this->postJson($this->tenantUrl("spa-api/v1/{$path}"), ['id_card' => 'AB1234567'])->assertJsonMissingValidationErrors('id_card');
        }
    }

    public function test_a_phone_is_found_however_it_was_saved(): void
    {
        $this->actingAs($this->userWithPermissions(['guardian.index']));
        DB::table('guardians')->where('id', 1)->update(['phone' => '3451234567']);
        DB::table('guardians')->where('id', 2)->update(['phone' => '(345) 999-4567']);
        $found = fn (string $term) => collect($this->getJson($this->tenantUrl('spa-api/v1/guardians?search=' . urlencode($term)))->assertOk()->json('data'))->pluck('id')->sort()->values()->all();
        foreach (['0345-1234567', '03451234567', '3451234567', '+92 345 1234567'] as $term) {
            $this->assertSame([1], $found($term), $term);
        }
        $this->assertSame([2], $found('0345-9994567'));
        $this->assertSame([1, 2], $found('0345'));
    }
}
