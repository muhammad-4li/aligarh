<?php

namespace Tests\Feature\Spa;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TenantTestCase;

/**
 * The filters of the lists other than students and fee invoices (D39). Demo: guardian 1 has Ali (Class 1,
 * latest invoice unpaid) and Sara (Class 2), guardian 2 has Hamza (Class 1) and Zainab (Class 2);
 * teacher 1 Ayesha Siddiqui; today is 20 Oct 2025.
 */
class ListFiltersApiTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->developer());
    }

    /** The ids (or another field) a list gives with these filters. */
    private function found(string $list, array $filters, string $field = 'id'): array
    {
        $rows = $this->getJson($this->tenantUrl("spa-api/v1/{$list}?" . http_build_query(['filter' => $filters])))->assertOk()->json('data');

        return collect($rows)->pluck($field)->sort()->values()->all();
    }

    private function add(string $table, array $row): int
    {
        return DB::table($table)->insertGetId($row + ['created_by' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_guardians(): void
    {
        $alone = $this->add('guardians', ['name' => 'Rashid Ali', 'phone' => '']);
        DB::table('students')->where('id', 4)->update(['active' => 0]);

        $this->assertSame([1, 2], $this->found('guardians', ['class_id' => 1]));
        // Zainab of Class 2 has left, so guardian 2 has no child studying there and only one studying at all.
        $this->assertSame([1], $this->found('guardians', ['class_id' => 2]));
        $this->assertSame([1], $this->found('guardians', ['siblings' => '1']));
        $this->assertSame([$alone], $this->found('guardians', ['missing' => 'phone']));
        $this->assertSame([1], $this->found('guardians', ['fee' => 'unpaid']));

        // A child who left can still owe fees.
        DB::table('students')->whereIn('id', [1, 2])->update(['active' => 0]);
        $this->assertSame([1], $this->found('guardians', ['fee' => 'unpaid']));

        // Without the fee permission the filter would give fees away, so it does nothing.
        $this->actingAs($this->userWithPermissions(['guardian.index']));
        $this->assertCount(3, $this->found('guardians', ['fee' => 'unpaid']));
    }

    public function test_teachers(): void
    {
        $base = ['religion' => 'Islam', 'qualification' => 'B.Ed', 'salary' => '30000'];
        $bilal = $this->add('teachers', $base + ['name' => 'Bilal', 'gender' => 'Male', 'subject' => 'Physics, Chemistry', 'phone' => null, 'date_of_joining' => '2025-09-01']);
        DB::table('teachers')->where('id', 1)->update(['gender' => 'Female', 'subject' => 'Mathematics', 'phone' => '03001234567', 'date_of_joining' => '2024-08-01']);
        DB::table('sections')->update(['teacher_id' => null]);
        DB::table('sections')->where('id', 1)->update(['teacher_id' => 1]);
        DB::table('users')->where('id', 2)->update(['user_type' => 'teacher', 'foreign_id' => 1]);

        $this->assertSame([$bilal], $this->found('teachers', ['gender' => 'Male']));
        $this->assertSame([1], $this->found('teachers', ['login' => '1']));
        $this->assertSame([$bilal], $this->found('teachers', ['login' => '0']));
        // A comma is part of the subject, not a list of two.
        $this->assertSame([$bilal], $this->found('teachers', ['job' => 'Physics, Chemistry']));
        $this->assertSame([1], $this->found('teachers', ['class_teacher' => '1']));
        $this->assertSame([$bilal], $this->found('teachers', ['class_teacher' => '0']));
        $this->assertSame([$bilal], $this->found('teachers', ['joined_from' => '2025-01-01', 'joined_to' => '2025-09-01']));
        $this->assertSame([$bilal], $this->found('teachers', ['missing' => 'phone']));
        $this->getJson($this->tenantUrl('spa-api/v1/teachers'))->assertJsonPath('jobs', ['Mathematics', 'Physics, Chemistry']);
    }

    public function test_employees_never_show_the_developers_job(): void
    {
        DB::table('employees')->where('id', 1)->update(['role' => 'Developer']);
        $guard = $this->add('employees', ['name' => 'Akbar', 'gender' => 'Male', 'religion' => 'Islam', 'role' => 'Guard', 'img_dir' => '', 'img_url' => '']);

        $this->assertSame([$guard], $this->found('employees', ['job' => 'Guard']));
        $this->assertSame([], $this->found('employees', ['job' => 'Developer']));
        $jobs = $this->getJson($this->tenantUrl('spa-api/v1/employees'))->json('jobs');
        $this->assertContains('Guard', $jobs);
        $this->assertNotContains('Developer', $jobs);
    }

    public function test_quizzes(): void
    {
        $quiz = fn (string $title, array $row) => DB::table('quizzes')->insert($row + ['id' => (string) Str::uuid(), 'title' => $title, 'class_id' => 1, 'academic_session_id' => 1, 'date' => '2025-10-15', 'total_marks' => 20]);
        $quiz('Tables', ['section_id' => 1, 'subject_id' => 2, 'teacher_id' => 1]);
        $quiz('Spelling', ['subject_id' => 1, 'date' => '2025-09-10']);
        DB::table('quiz_result')->insert(['id' => (string) Str::uuid(), 'quiz_id' => DB::table('quizzes')->where('title', 'Tables')->value('id'), 'student_id' => 1, 'present' => 1, 'obtain_marks' => 18]);

        foreach ([['section_id' => 1], ['subject_id' => 2], ['teacher_id' => 1], ['marked' => '1'], ['from' => '2025-10-01'], ['class_id' => 1, 'subject_id' => 2]] as $filters) {
            $this->assertSame(['Tables'], $this->found('quizzes', $filters, 'title'), json_encode($filters));
        }
        $this->assertSame(['Spelling'], $this->found('quizzes', ['marked' => '0'], 'title'));
        $this->assertSame(['Spelling'], $this->found('quizzes', ['to' => '2025-09-10'], 'title'));
    }

    public function test_enquiries(): void
    {
        DB::table('visitor_students')->delete();
        $row = ['session_id' => 1, 'father_name' => 'Imran', 'class_id' => 1, 'date_of_visiting' => '2025-10-18'];
        $girl = $this->add('visitor_students', $row + ['name' => 'Ayesha', 'gender' => 'Female', 'last_school' => 'Little Stars, Gulshan']);
        $boy = $this->add('visitor_students', $row + ['name' => 'Omar', 'gender' => 'Male', 'last_school' => null]);

        $this->assertSame([$girl], $this->found('enquiries', ['last_school' => 'Little Stars, Gulshan']));
        $this->assertSame([$boy], $this->found('enquiries', ['gender' => 'Male']));
        $this->getJson($this->tenantUrl('spa-api/v1/enquiries'))->assertJsonPath('schools', ['Little Stars, Gulshan'])->assertJsonPath('meta.total', 2);
    }

    public function test_leave(): void
    {
        DB::table('attendance_leaves')->delete();
        $leave = fn (string $type, int $id, string $from, string $to) => $this->add('attendance_leaves', ['person_type' => $type, 'person_id' => $id, 'from_date' => $from, 'to_date' => $to]);
        $ali = $leave('student', 1, '2025-10-01', '2025-10-10');
        $sara = $leave('student', 2, '2025-10-20', '2025-10-20');
        $leave('teacher', 1, '2025-11-01', '2025-11-02');

        // Teacher 1 has the same number as Ali, but is not in Class 1.
        $this->assertSame([$ali], $this->found('attendance/leaves', ['class_id' => 1]));
        // A leave that began before the period and runs into it counts.
        $this->assertSame([$ali], $this->found('attendance/leaves', ['from' => '2025-10-05', 'to' => '2025-10-07']));
        $this->assertSame([$ali, $sara], $this->found('attendance/leaves', ['from' => '2025-10-10', 'to' => '2025-10-31']));
    }

    public function test_expenses_and_their_total(): void
    {
        $this->add('expenses', ['type' => 'Bills', 'description' => 'Water', 'amount' => 3000, 'date' => '2025-10-02']);

        $this->getJson($this->tenantUrl('spa-api/v1/expenses?filter[amount_from]=3000&filter[amount_to]=5000'))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.description', 'Water')->assertJsonPath('total_amount', '3000.00');
        // Values that make no sense are ignored: the whole list, not an error.
        $this->assertCount(2, $this->found('expenses', ['amount_from' => 'abc', 'from' => ['x'], 'to' => '2025-99-99']));
    }

    public function test_vouchers_items_and_vendors(): void
    {
        $chalk = $this->add('items', ['name' => 'Chalk', 'category' => 'Stationery', 'qty' => 0, 'location' => 'Store room']);
        $low = $this->add('items', ['name' => 'Paper', 'category' => 'Stationery', 'qty' => 3, 'qty_level' => 5]);
        $vendor = $this->add('vendors', ['v_name' => 'New shop', 'c_name' => 'Saad']);
        $voucher = $this->add('vouchers', ['vendor_id' => 1, 'voucher_no' => 'V-0002', 'net_amount' => 900, 'voucher_date' => '2025-10-05']);
        DB::table('voucher_details')->insert(['voucher_id' => $voucher, 'item_id' => $chalk, 'qty' => 9, 'rate' => 100]);

        $this->assertSame([$voucher], $this->found('vouchers', ['item_id' => $chalk]));
        $this->assertSame([$voucher], $this->found('vouchers', ['amount_to' => 900]));
        $this->assertSame([1], $this->found('vouchers', ['amount_from' => 901]));

        $this->assertSame([$chalk], $this->found('items', ['stock' => 'out']));
        $this->assertSame([$low], $this->found('items', ['stock' => 'low']));
        $this->assertSame([$low], $this->found('items', ['low' => '1']));
        $this->assertSame([$chalk], $this->found('items', ['location' => 'Store room']));
        $this->getJson($this->tenantUrl('spa-api/v1/items'))->assertJsonPath('locations', ['Store room']);

        $this->assertSame([1], $this->found('vendors', ['vouchers' => '1']));
        $this->assertSame([$vendor], $this->found('vendors', ['vouchers' => '0']));
        $this->assertSame([$vendor], $this->found('vendors', ['missing' => 'phone']));
    }

    public function test_books(): void
    {
        $gone = $this->add('books', ['title' => 'Urdu Qaida', 'author' => 'Feroz Sons', 'publisher' => 'Feroz, Lahore', 'qty' => null, 'rate' => 150]);

        $this->assertSame([$gone], $this->found('books', ['copies' => '0']));
        $this->assertSame([1], $this->found('books', ['copies' => '1']));
        $this->assertSame([$gone], $this->found('books', ['author' => 'Feroz Sons']));
        $this->assertSame([$gone], $this->found('books', ['publisher' => 'Feroz, Lahore']));
        $this->assertSame([1], $this->found('books', ['price_from' => 151]));
        $this->getJson($this->tenantUrl('spa-api/v1/books'))->assertJsonPath('authors', ['Feroz Sons', 'Oxford'])->assertJsonPath('publishers', ['Feroz, Lahore']);
    }

    public function test_users_by_session(): void
    {
        DB::table('users')->where('id', 2)->update(['allow_session' => json_encode(['1', '12'])]);

        $this->assertSame([2], $this->found('users', ['session_id' => 12]));
        // Session 2 is not session 12.
        $this->assertSame([], $this->found('users', ['session_id' => 2]));
    }

    public function test_message_log_dates(): void
    {
        DB::table('notifications_log')->delete();
        foreach (['2025-10-01 23:30:00', '2025-10-02 08:00:00'] as $at) {
            DB::table('notifications_log')->insert(['type' => 'sms', 'phone' => '03001234567', 'message' => $at, 'status_code' => 200, 'created_by' => 1, 'created_at' => $at]);
        }

        $this->assertSame(['2025-10-01 23:30:00'], $this->found('message-logs', ['to' => '2025-10-01'], 'message'));
        $this->assertSame(['2025-10-02 08:00:00'], $this->found('message-logs', ['from' => '2025-10-02', 'to' => '2025-10-02', 'status' => 'sent'], 'message'));
    }
}
