<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * A small but complete school for local development and automated tests.
 *
 * Run inside a tenant: php artisan tenants:seed --class=DemoSchoolSeeder --tenants=<id>
 * It expects the default seeders (users, roles, permissions) to have run first, and
 * uses the first academic session created by the tenant migrations.
 *
 * Rows are inserted with the query builder on purpose: model events read Auth::user(),
 * which does not exist while seeding.
 */
class DemoSchoolSeeder extends Seeder
{
    public function run(): void
    {
        $now = CarbonImmutable::now();
        $by = ['created_by' => 1, 'created_at' => $now, 'updated_at' => $now];
        $sessionId = (int) DB::table('academic_sessions')->orderBy('id')->value('id');

        $this->call(ExamGradeSeeder::class);

        // Staff
        $teacherId = DB::table('teachers')->insertGetId($by + [
            'name' => 'Ayesha Siddiqui', 'qualification' => 'M.Sc Mathematics', 'gender' => 'Female',
            'salary' => '45000', 'phone' => '03001234567', 'email' => 'ayesha@demo.test',
            'subject' => 'Mathematics', 'date_of_joining' => '2022-08-01',
        ]);
        DB::table('employees')->insert($by + [
            'name' => 'Imran Khan', 'religion' => 'Islam', 'gender' => 'Male', 'role' => 'Accountant',
            'salary' => 40000, 'img_dir' => '', 'img_url' => '', 'phone' => '03007654321',
            'date_of_joining' => '2021-03-15',
        ]);

        // Classes, sections, subjects
        $classIds = [];
        foreach ([1 => 'Class 1', 2 => 'Class 2'] as $numeric => $name) {
            $classId = DB::table('classes')->insertGetId($by + [
                'name' => $name, 'numeric_name' => $numeric, 'prifix' => 'C' . $numeric, 'teacher_id' => $teacherId,
            ]);
            $sectionId = DB::table('sections')->insertGetId($by + [
                'name' => 'A', 'nick_name' => $name . ' A', 'class_id' => $classId,
                'teacher_id' => $teacherId, 'capacity' => 30,
            ]);
            foreach (['English', 'Mathematics', 'Urdu'] as $subject) {
                DB::table('subjects')->insert($by + [
                    'name' => $subject, 'book' => $subject . ' Book ' . $numeric, 'examinable' => 1,
                    'class_id' => $classId, 'teacher_id' => $teacherId,
                ]);
            }
            $classIds[$classId] = $sectionId;
        }

        // Guardians and students
        $guardianIds = [
            DB::table('guardians')->insertGetId($by + ['name' => 'Tariq Mehmood', 'phone' => '03111111111', 'profession' => 'Engineer', 'address' => 'Gulshan-e-Iqbal, Karachi']),
            DB::table('guardians')->insertGetId($by + ['name' => 'Nadia Hussain', 'phone' => '03222222222', 'profession' => 'Doctor', 'address' => 'DHA, Karachi']),
        ];

        $students = [
            ['Ali Tariq', 'Tariq Mehmood', 'Male', 0],
            ['Sara Tariq', 'Tariq Mehmood', 'Female', 0],
            ['Hamza Hussain', 'Faisal Hussain', 'Male', 1],
            ['Zainab Hussain', 'Faisal Hussain', 'Female', 1],
        ];
        $studentIds = [];
        foreach ($students as $i => [$name, $father, $gender, $guardian]) {
            $classId = array_keys($classIds)[$i % 2];
            $tuition = 3000;
            $discount = $i === 3 ? 500 : 0;
            $studentIds[] = $studentId = DB::table('students')->insertGetId($by + [
                'class_id' => $classId, 'section_id' => $classIds[$classId], 'session_id' => $sessionId,
                'name' => $name, 'father_name' => $father, 'gr_no' => 'GR-' . (101 + $i),
                'guardian_id' => $guardianIds[$guardian], 'guardian_relation' => 'Father', 'gender' => $gender,
                'religion' => 'Islam', 'date_of_birth' => '2017-0' . ($i + 1) . '-10',
                'date_of_admission' => '2025-04-05', 'date_of_enrolled' => '2025-04-05',
                'tuition_fee' => $tuition, 'discount' => $discount, 'late_fee' => 200,
                'net_amount' => $tuition - $discount, 'total_amount' => $tuition, 'active' => 1,
            ]);
            // The student form keeps one history row per session (used by transcripts and promotions).
            DB::table('academic_session_history')->insert([
                'student_id' => $studentId, 'academic_session_id' => $sessionId, 'class_id' => $classId,
                'created_by' => 1, 'created_at' => $now,
            ]);
        }

        // Fees: one paid and one unpaid invoice for the first student
        foreach ([[true, '2025-04-01'], [false, '2025-05-01']] as [$paid, $month]) {
            $invoiceId = DB::table('invoice_master')->insertGetId($by + [
                'user_id' => 1, 'student_id' => $studentIds[0], 'gr_no' => 'GR-101',
                'payment_month' => $month, 'discount' => 0, 'paid_amount' => $paid ? 3000 : 0,
                'payment_type' => 'Cash', 'total_amount' => 3000, 'net_amount' => 3000, 'late_fee' => 200,
                'due_date' => substr($month, 0, 8) . '10', 'date' => $month,
                'date_of_payment' => $paid ? substr($month, 0, 8) . '08' : $month,
            ]);
            DB::table('invoice_details')->insert([
                'invoice_id' => $invoiceId, 'fee_name' => 'Tuition Fee', 'amount' => 3000,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('invoice_months')->insert([
                'student_id' => $studentIds[0], 'invoice_id' => $invoiceId, 'month' => $month,
            ]);
        }

        // Attendance for today
        foreach ($studentIds as $i => $studentId) {
            DB::table('student_attendances')->insert($by + [
                'student_id' => $studentId, 'status' => $i === 2 ? 0 : 1, 'date' => $now->toDateString(), 'user_id' => 1,
            ]);
        }

        // Exam (results are entered through the app in tests)
        DB::table('exams')->insert($by + [
            'category_id' => 2, 'academic_session_id' => $sessionId, 'name' => 'First Term Exam',
            'start_date' => '2025-09-01', 'end_date' => '2025-09-10', 'active' => 1,
        ]);

        // Timetable
        $firstClass = array_key_first($classIds);
        DB::table('routines')->insert($by + [
            'class_id' => $firstClass, 'section_id' => $classIds[$firstClass],
            'subject_id' => DB::table('subjects')->where('class_id', $firstClass)->value('id'),
            'teacher_id' => $teacherId, 'day' => 'Monday', 'from_time' => '08:00', 'to_time' => '08:40',
        ]);

        // Finance and inventory
        DB::table('expenses')->insert($by + ['type' => 'bills', 'description' => 'Electricity bill', 'amount' => 12000, 'date' => $now->toDateString()]);
        $vendorId = DB::table('vendors')->insertGetId($by + ['v_name' => 'Karachi Stationers', 'c_name' => 'Bilal', 'phone' => '02134567890']);
        $itemId = DB::table('items')->insertGetId($by + ['name' => 'Whiteboard marker', 'category' => 'Stationery', 'qty' => 50, 'qty_level' => 10]);
        $voucherId = DB::table('vouchers')->insertGetId($by + ['vendor_id' => $vendorId, 'voucher_no' => 'V-0001', 'net_amount' => 2500, 'voucher_date' => $now->toDateString()]);
        DB::table('voucher_details')->insert(['voucher_id' => $voucherId, 'item_id' => $itemId, 'qty' => 50, 'rate' => 50, 'created_at' => $now, 'updated_at' => $now]);

        // Library and notices
        DB::table('books')->insert($by + ['title' => 'Oxford English Grammar', 'author' => 'Oxford', 'qty' => 5, 'rate' => 850]);
        DB::table('notice_boards')->insert([
            'title' => 'Parent-teacher meeting', 'notice' => 'PTM on Saturday at 10 AM.',
            'till_date' => $now->addDays(7)->toDateString(), 'user_id' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }
}
