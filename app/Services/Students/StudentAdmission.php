<?php

namespace App\Services\Students;

use App\Model\AcademicSessionHistory;
use App\Model\AdditionalFee;
use App\Model\Classe;
use App\Model\Section;
use App\Model\Student;
use App\Model\User;
use App\Model\VisitorStudent;
use Illuminate\Support\Facades\DB;

/**
 * Admits a student and edits one, with the rules agreed for the new UI:
 *
 *  - The GR number is set once at admission: class prefix + section nick name + "-" + the number typed
 *    (as the classic screen does). It is kept when the class or section changes later (D15).
 *  - Fees are set at admission: total = tuition + every active additional fee; net = total - discount.
 *    Later fee changes belong to the fee module.
 *  - The class is recorded in academic_session_history for the session the student belongs to.
 */
class StudentAdmission
{
    public static function grNumber(Classe $class, Section $section, string $number): string
    {
        return $class->prifix . $section->nick_name . '-' . $number;
    }

    /** Students that may still be admitted, or null when the school has no limit. */
    public static function placesLeft(): ?int
    {
        $capacity = tenant('system_info')['general']['student_capacity'] ?? null;
        if (! is_numeric($capacity) || (int) $capacity <= 0) {
            return null;
        }

        return max((int) $capacity - Student::active()->count(), 0);
    }

    /** @param array<string, mixed> $data validated input */
    public function admit(array $data, User $by): Student
    {
        return DB::transaction(function () use ($data, $by) {
            $class = Classe::findOrFail($data['class_id']);
            $section = Section::findOrFail($data['section_id']);

            $additional = collect($data['additional_fees'] ?? []);
            $total = (int) $data['tuition_fee'] + (int) $additional->where('active', true)->sum('amount');
            $discount = (int) ($data['discount'] ?? 0);

            $student = new Student;
            $this->fillDetails($student, $data);
            $student->forceFill([
                'class_id' => $class->id,
                'section_id' => $section->id,
                'session_id' => $by->academic_session,
                'gr_no' => self::grNumber($class, $section, (string) $data['gr_number']),
                'tuition_fee' => (int) $data['tuition_fee'],
                'late_fee' => (int) ($data['late_fee'] ?? 0),
                'discount' => $discount,
                'total_amount' => $total,
                'net_amount' => $total - $discount,
                'active' => 1,
                'created_by' => $by->id,
            ])->save();

            foreach ($additional as $fee) {
                (new AdditionalFee)->forceFill([
                    'student_id' => $student->id,
                    'fee_name' => $fee['name'],
                    'amount' => (int) $fee['amount'],
                    'onetime' => (bool) ($fee['one_time'] ?? false),
                    'active' => (bool) ($fee['active'] ?? true),
                ])->save();
            }

            $this->recordClass($student, $student->session_id, $by);

            if (! empty($data['enquiry_id'])) {
                VisitorStudent::query()->whereKey($data['enquiry_id'])->update(['student_id' => $student->id, 'updated_by' => $by->id]);
            }

            return $student;
        });
    }

    /** @param array<string, mixed> $data validated input */
    public function update(Student $student, array $data, User $by, bool $mayChangeClass): Student
    {
        return DB::transaction(function () use ($student, $data, $by, $mayChangeClass) {
            $this->fillDetails($student, $data);
            $student->gr_no = $data['gr_no'];

            $classChanged = false;
            if ($mayChangeClass && isset($data['class_id'], $data['section_id'])) {
                $classChanged = (int) $student->class_id !== (int) $data['class_id'];
                $student->class_id = (int) $data['class_id'];
                $student->section_id = (int) $data['section_id'];
            }

            $student->updated_by = $by->id;
            $student->save();

            if ($classChanged) {
                // The classic screen wrote the change into the admission session's row (B24); the class
                // belongs to the session the user is working in.
                $this->recordClass($student, $by->academic_session ?: $student->session_id, $by);
            }

            return $student;
        });
    }

    /** @param array<string, mixed> $data */
    private function fillDetails(Student $student, array $data): void
    {
        $student->forceFill([
            'name' => $data['name'],
            'father_name' => $data['father_name'],
            'gender' => $data['gender'],
            'date_of_birth' => $data['date_of_birth'],
            'place_of_birth' => $data['place_of_birth'] ?? null,
            'religion' => $data['religion'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'guardian_id' => $data['guardian_id'],
            'guardian_relation' => $data['guardian_relation'],
            'date_of_admission' => $data['date_of_admission'],
            'date_of_enrolled' => $data['date_of_enrolled'],
            'receipt_no' => $data['receipt_no'] ?? null,
            'last_school' => $data['last_school'] ?? null,
            'seeking_class' => $data['seeking_class'] ?? null,
        ]);
    }

    private function recordClass(Student $student, int $sessionId, User $by): void
    {
        $history = AcademicSessionHistory::query()
            ->firstOrNew(['student_id' => $student->id, 'academic_session_id' => $sessionId]);
        $history->class_id = $student->class_id;
        $history->created_by ??= $by->id;
        $history->save();
    }
}
