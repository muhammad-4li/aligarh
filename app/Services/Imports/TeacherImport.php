<?php

namespace App\Services\Imports;

use App\Http\Controllers\Spa\V1\Staff\StaffController;
use App\Http\Controllers\Spa\V1\Staff\TeacherController;
use App\Model\Teacher;

/** Teachers, with the rules of the "Add a teacher" form. */
class TeacherImport extends ListImport
{
    public function __construct(private TeacherController $form) {}

    public function permission(): string { return 'teacher.add'; }

    protected function model(): string { return Teacher::class; }

    protected function words(): array { return ['teacher', 'teachers']; }

    protected function sameBy(): array { return ['name', 'phone']; }

    protected function onlyOnce(): string { return 'id_card'; }

    protected function rules(): array { return $this->form->fieldRules(); }

    protected function messages(): array { return StaffController::MESSAGES; }

    public function columns(): array
    {
        return [
            self::column('name', 'Name', true, example: 'Ayesha Siddiqui'),
            self::column('gender', 'Gender', true, 'choice', options: ['Male', 'Female'], example: 'Female'),
            self::column('qualification', 'Qualification', true, example: 'MA English'),
            self::column('salary', 'Monthly salary', true, 'number', hint: '0 if none.', example: '45000'),
            self::column('subject', 'Subject', example: 'English'),
            self::column('phone', 'Phone', kind: 'phone', example: '0300-1234567'),
            self::column('email', 'Email', kind: 'email', example: 'ayesha@example.com'),
            self::column('id_card', 'ID card number', kind: 'id_card', example: '35201-1234567-1'),
            self::column('date_of_birth', 'Date of birth', kind: 'date', example: '25/03/1990'),
            self::column('date_of_joining', 'Joining date', kind: 'date', example: '01/04/2020'),
            self::column('f_name', 'Father name', example: 'Siddiq Ahmed'),
            self::column('husband_name', 'Husband name'),
            self::column('religion', 'Religion', example: 'Islam'),
            self::column('address', 'Address', example: 'House 12, Block B'),
        ];
    }

    protected function used(array $ids): array
    {
        return self::pointedAt('teacher_id', $ids)->concat(self::peopleInUse('teacher', $ids))->all();
    }
}
