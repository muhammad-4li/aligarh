<?php

namespace App\Services\Imports;

use App\Http\Controllers\Spa\V1\Staff\EmployeeController;
use App\Http\Controllers\Spa\V1\Staff\StaffController;
use App\Model\Employee;

/** Employees, with the rules of the "Add an employee" form. */
class EmployeeImport extends ListImport
{
    public function __construct(private EmployeeController $form) {}

    public function permission(): string { return 'employee.add'; }

    protected function model(): string { return Employee::class; }

    protected function words(): array { return ['employee', 'employees']; }

    protected function sameBy(): array { return ['name', 'phone']; }

    protected function onlyOnce(): string { return 'id_card'; }

    protected function rules(): array { return $this->form->fieldRules(); }

    protected function messages(): array { return StaffController::MESSAGES; }

    protected function record(array $cells): array { return $cells + $this->form->createDefaults(); }

    public function columns(): array
    {
        return [
            self::column('name', 'Name', true, example: 'Imran Ali'),
            self::column('gender', 'Gender', true, 'choice', options: ['Male', 'Female'], example: 'Male'),
            self::column('role', 'Job', true, example: 'Accountant'),
            self::column('religion', 'Religion', true, example: 'Islam'),
            self::column('salary', 'Monthly salary', true, 'number', hint: '0 if none.', example: '35000'),
            self::column('qualification', 'Qualification', example: 'B.Com'),
            self::column('phone', 'Phone', kind: 'phone', example: '0300-1234567'),
            self::column('email', 'Email', kind: 'email', example: 'imran@example.com'),
            self::column('id_card', 'ID card number', kind: 'id_card', example: '35201-1234567-1'),
            self::column('date_of_birth', 'Date of birth', kind: 'date', example: '25/03/1990'),
            self::column('date_of_joining', 'Joining date', kind: 'date', example: '01/04/2020'),
            self::column('address', 'Address', example: 'House 12, Block B'),
        ];
    }

    protected function used(array $ids): array
    {
        return self::pointedAt('employee_id', $ids)->concat(self::peopleInUse('employee', $ids))->all();
    }
}
