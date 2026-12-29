<?php

namespace Database\Seeders;

use App\Model\Student;
use App\Model\User;
use App\Services\Fees\InvoiceCreator;
use App\Services\Students\CertificateTemplates;
use App\Support\TenantSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Turns the "aligarh" demo school into two realistic school years for reviewing the app:
 * a full 2025-2026, every student moved up on 1 April 2026, and 2026-2027 up to today.
 *
 * Run once, after a backup: php artisan tenants:seed --class=DemoSessionsSeeder --tenants=aligarh
 *
 *  - It REPLACES the names and contact details of everyone in the school with made-up ones and removes
 *    the test rows of 2025-2026. It refuses production, any other school, or a school that already has 2026-2027.
 *  - Everything runs in one transaction. No job is dispatched, so no SMS or email goes out.
 *  - Phones start with 399 and CNICs with 49999 (not issued to anyone), emails use example.com, so a
 *    message sent from the demo later cannot reach a real person.
 *  - Rows are written with the query builder (model events read Auth::user()), except invoices, which are
 *    made by InvoiceCreator so arrears and totals are the app's own.
 */
class DemoSessionsSeeder extends Seeder
{
    private const TENANT = 'aligarh';

    private const BY = 2; // the school's admin login

    private const SESSION_25 = 6;

    /** Class → next class, as this school promoted in 2019 and 2025 (S.M.II goes straight to Grade I). */
    private const NEXT = [1 => 29, 29 => 30, 30 => 31, 41 => 31, 31 => 32, 32 => 33, 33 => 34, 34 => 35, 35 => 36, 36 => 37, 37 => 38, 38 => 40, 40 => 39];

    private const ORDER = [1, 29, 30, 41, 31, 32, 33, 34, 35, 36, 37, 38, 40, 39];

    private const HOLIDAYS = [
        '2025-04-01', '2025-04-02', '2025-05-01', '2025-08-14', '2025-09-05', '2025-12-25', '2026-02-05', '2026-03-20', '2026-03-23',
        '2026-05-01', '2026-05-27', '2026-05-28', '2026-05-29', '2026-08-14', '2026-08-26', '2026-11-09', '2026-12-25',
    ];

    private const BOYS = ['Ahmed', 'Ali', 'Hamza', 'Usman', 'Bilal', 'Hassan', 'Hussain', 'Umar', 'Abdullah', 'Ibrahim', 'Zain', 'Saad', 'Talha', 'Fahad', 'Daniyal', 'Rayyan', 'Arham', 'Huzaifa', 'Taha', 'Mustafa', 'Shayan', 'Ayaan', 'Hashir', 'Moiz', 'Rohan', 'Sameer', 'Faizan', 'Junaid', 'Anas', 'Haris', 'Owais', 'Kashan', 'Zohaib', 'Shahzaib', 'Abdul Rafay', 'Abdul Hadi', 'Muneeb', 'Areeb', 'Subhan', 'Yahya'];

    private const GIRLS = ['Ayesha', 'Fatima', 'Zainab', 'Maryam', 'Hira', 'Sana', 'Iqra', 'Aiman', 'Laiba', 'Areeba', 'Hafsa', 'Khadija', 'Amna', 'Noor', 'Eman', 'Mahnoor', 'Kinza', 'Rida', 'Sidra', 'Anaya', 'Alishba', 'Minahil', 'Javeria', 'Bushra', 'Rabia', 'Urooj', 'Maham', 'Zoya', 'Hoorain', 'Inaya', 'Aleena', 'Tooba', 'Warisha', 'Dua', 'Fiza', 'Mehak', 'Sumaiya', 'Umaima', 'Wania', 'Yusra'];

    private const MEN = ['Tariq', 'Imran', 'Kamran', 'Shahid', 'Nadeem', 'Asif', 'Rashid', 'Khalid', 'Javed', 'Waseem', 'Naveed', 'Faisal', 'Adnan', 'Salman', 'Arif', 'Zahid', 'Iqbal', 'Aslam', 'Akram', 'Saleem', 'Farhan', 'Rizwan', 'Kashif', 'Shakeel', 'Pervaiz', 'Mushtaq', 'Ghulam Rasool', 'Abdul Qadir', 'Sajid', 'Irfan', 'Amir', 'Noman', 'Zubair', 'Yousuf', 'Haroon', 'Ejaz', 'Babar', 'Tanveer', 'Masood', 'Wajid'];

    private const WOMEN = ['Nadia', 'Shazia', 'Saima', 'Farzana', 'Rubina', 'Samina', 'Uzma', 'Nasreen', 'Shabana', 'Tahira', 'Rukhsana', 'Ghazala', 'Humaira', 'Asma', 'Naila', 'Fouzia', 'Lubna', 'Sadia', 'Erum', 'Kiran', 'Sobia', 'Nighat', 'Robina', 'Bushra', 'Shaista', 'Mehwish', 'Aneela', 'Tabassum', 'Yasmeen', 'Parveen'];

    private const SURNAMES = ['Khan', 'Siddiqui', 'Ansari', 'Qureshi', 'Sheikh', 'Malik', 'Raza', 'Memon', 'Soomro', 'Farooqui', 'Zaidi', 'Rizvi', 'Baig', 'Mirza', 'Hashmi', 'Chaudhry', 'Abbasi', 'Butt', 'Awan', 'Jamali', 'Lodhi', 'Kazmi', 'Usmani', 'Shaikh', 'Bhatti', 'Mughal', 'Naqvi', 'Alvi'];

    private const AREAS = ['Gulshan-e-Iqbal', 'North Nazimabad', 'Federal B Area', 'Nazimabad No. 3', 'Gulistan-e-Jauhar', 'North Karachi', 'Buffer Zone', 'Liaquatabad', 'New Karachi', 'Malir Cantt', 'Shah Faisal Colony', 'PECHS', 'Surjani Town', 'Azizabad', 'Karimabad'];

    private const JOBS = ['Shopkeeper', 'Bank Officer', 'Civil Engineer', 'Electrician', 'Government Employee', 'Accountant', 'Doctor', 'Pharmacist', 'School Teacher', 'Garments Trader', 'Software Developer', 'Driver', 'Factory Supervisor', 'Police Officer', 'Lawyer', 'Sales Manager', 'Mechanic', 'Tailor', 'Textile Exporter', 'Property Dealer'];

    private const SCHOOLS = ['The City Grammar School', 'Little Stars Academy', 'Green Valley Public School', 'New Horizon School', 'Bright Future Secondary School', 'Al-Noor Model School', 'Happy Kids Montessori', 'Pak Islamia School', 'Oak Tree Grammar School', 'Sunrise Children Academy'];

    private const TUITION = [
        self::SESSION_25 => [4500, 5200, 6000, 7000],
        0 => [5000, 5800, 6600, 7700], // 2026-2027
    ];

    private const TEACHERS = [ // id => [subject, qualification, salary]
        1 => ['Senior Montessori III', 'B.A, Montessori Diploma', 30000], 2 => ['Montessori Directress', 'B.A, Montessori Diploma', 34000],
        3 => ['Montessori Co-Teacher', 'B.A, P.T.C', 21000], 4 => ['Senior Montessori I', 'M.A Economics, Montessori Diploma', 32000],
        5 => ['Senior Montessori I Co-Teacher', 'B.A', 20500], 6 => ['Senior Montessori II', 'B.A, Montessori Diploma', 31500],
        7 => ['Senior Montessori II Co-Teacher', 'B.Com', 20500], 8 => ['English and Social Studies (Grade I-II)', 'B.A, B.Ed', 25000],
        9 => ['Mathematics and Science (Grade I-II)', 'M.Sc Biotechnology', 27000], 10 => ['Social Studies', 'M.A History, B.Ed', 28000],
        11 => ['English Language', 'M.A English', 31000], 12 => ['English Literature', 'M.A English Literature', 31000],
        13 => ['Mathematics', 'B.Sc, B.Ed', 30000], 14 => ['Urdu', 'M.A Urdu', 27500], 15 => ['General Science', 'M.Sc Physiology', 30000],
        16 => ['Art and Physical Education', 'B.F.A', 22000], 17 => ['Computer Studies', 'BS Computer Science', 30000],
        18 => ['Islamiat', 'M.A Islamic Studies', 26000], 19 => ['Montessori Directress', 'B.A, Montessori Diploma', 29000],
        20 => ['Mathematics (Grade VII-X)', 'M.Sc Mathematics', 40000], 21 => ['Physics', 'M.Sc Physics', 40000],
        22 => ['Montessori Co-Teacher', 'Intermediate, P.T.C', 20000], 23 => ['Montessori Directress', 'B.A, Montessori Diploma', 28500],
        24 => ['English (Grade IX-X)', 'M.A English, M.Ed', 42000], 25 => ['Urdu and Islamiat (Grade I-II)', 'B.A, B.Ed', 24000],
        26 => ['Sindhi', 'M.A Sindhi', 25000], 27 => ['Computer (Grade I-II)', 'BCS', 24000], 28 => ['Montessori Co-Teacher', 'B.A', 20000],
        29 => ['Senior Montessori III Co-Teacher', 'B.Com', 20000], 30 => ['Principal', 'M.A Education, M.Ed', 85000],
        31 => ['Urdu (Grade VIII-X)', 'M.A Urdu, B.Ed', 36000], 32 => ['Biology', 'M.Sc Zoology', 38000],
        33 => ['Chemistry', 'M.Sc Chemistry', 38000], 34 => ['Computer Science (Grade IX-X)', 'MCS', 41000],
    ];

    private CarbonImmutable $today;

    private int $session26 = 0;

    /** @var array<int, array{id:int, class25:?int, class26:?int, from:string, to:?string, ability:float, attend:float, payer:string, new:?string, guardian:int, gender:string}> */
    private array $students = [];

    /** @var array<string, true> */
    private array $usedNames = [];

    /** @var array<int, array{first:string, surname:string, father:string, jitter:int, address:string, phone:string}> */
    private array $families = [];

    private int $phone = 1000000;

    private int $cnic = 1000000;

    private int $gr = 530;

    /** @var array<string, array<int, array<string, int>>> person type → person → date → leave id */
    private array $leaves = [];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSessionsSeeder never runs in production: it changes the records of a whole school.');
        }
        if (! tenancy()->initialized || tenant('id') !== self::TENANT) {
            throw new RuntimeException('DemoSessionsSeeder only runs in the "' . self::TENANT . '" demo school.');
        }
        if (DB::table('academic_sessions')->where('end', '>', '2026-04-01')->exists()) {
            throw new RuntimeException('Session 2026-2027 already exists: restore the backup before running this again.');
        }

        mt_srand(20262027);
        $this->today = CarbonImmutable::today();
        Auth::setUser(User::query()->findOrFail(self::BY));
        DB::disableQueryLog();

        DB::transaction(function () {
            $step = function (string $title, callable $work) {
                $this->command?->line("  {$title}");
                $work();
            };
            $step('Removing the 2025-2026 test rows', $this->removeTestRows(...));
            $step('Session 2026-2027', $this->addSession(...));
            $step('Teachers and employees', $this->staff(...));
            $step('Classes, sections and subjects', $this->academics(...));
            $step('Guardians and students', $this->people(...));
            $step('Leave and attendance', $this->attendance(...));
            $step('Fees and invoices', $this->fees(...));
            $step('Exams', $this->exams(...));
            $step('Quizzes', $this->quizzes(...));
            $step('Timetable', $this->timetable(...));
            $step('Expenses, stock and library', $this->finance(...));
            $step('Enquiries, interviews and certificates', $this->paperwork(...));
            $step('Notices, notifications and message logs', $this->messages(...));
        });
    }

    // ---- 1. Clearing and the session ------------------------------------------------------------

    private function removeTestRows(): void
    {
        $window = ['2025-04-01', '2026-03-31'];
        $invoices = DB::table('invoice_master')->whereBetween('date', ['2025-06-01', '2026-03-31'])->pluck('id');
        DB::table('invoice_details')->whereIn('invoice_id', $invoices)->delete();
        DB::table('invoice_months')->whereIn('invoice_id', $invoices)->delete();
        DB::table('invoice_master')->whereIn('id', $invoices)->delete();
        foreach (['student_attendances', 'teacher_attendances', 'employee_attendances'] as $table) {
            DB::table($table)->whereBetween('date', $window)->delete();
        }
        DB::table('attendance_leaves')->whereBetween('from_date', $window)->delete();
        foreach (['student_results', 'exam_remarks', 'subject_result_attributes'] as $table) {
            DB::table($table)->where('exam_id', 7)->delete();
        }
        DB::table('expenses')->whereBetween('date', $window)->delete();
    }

    private function addSession(): void
    {
        $this->session26 = DB::table('academic_sessions')->insertGetId(['start' => '2026-04-01', 'end' => '2027-03-31', 'title' => '2026-2027']);
        foreach (DB::table('users')->where('active', 1)->get(['id', 'allow_session']) as $user) {
            $allowed = array_values(array_unique([...(json_decode((string) $user->allow_session, true) ?: []), (string) self::SESSION_25, (string) $this->session26]));
            DB::table('users')->where('id', $user->id)->update(['allow_session' => json_encode($allowed), 'academic_session' => $this->session26]);
        }
    }

    // ---- 2. Staff and academics -----------------------------------------------------------------

    private function staff(): void
    {
        foreach (DB::table('teachers')->orderBy('id')->get(['id', 'gender']) as $teacher) {
            [$subject, $qualification, $salary] = self::TEACHERS[$teacher->id];
            $female = $teacher->gender === 'Female';
            $surname = $this->pick(self::SURNAMES);
            $name = $this->unique(fn () => $this->pick($female ? self::WOMEN : self::MEN) . ' ' . $surname);
            DB::table('teachers')->where('id', $teacher->id)->update([
                'name' => $name, 'subject' => $subject, 'qualification' => $qualification, 'salary' => (string) $salary, 'religion' => 'Islam',
                'f_name' => $this->pick(self::MEN) . ' ' . $surname,
                'husband_name' => $female && $this->chance(55) ? $this->pick(self::MEN) . ' ' . $surname : null,
                'phone' => $this->phone(), 'email' => $this->email($name), 'address' => $this->address(),
                'id_card' => $this->cnic($female), 'date_of_birth' => $this->between('1975-01-01', '1998-12-31'),
                'date_of_joining' => $this->between('2014-04-01', '2024-08-20'), 'updated_by' => self::BY,
            ]);
        }

        $roles = [5 => ['Director', 120000], 2 => ['Administrator', 60000], 3 => ['Computer Operator', 32000], 4 => ['Computer Operator', 30000], 6 => ['Computer Operator', 30000], 9 => ['Office Assistant', 28000]];
        foreach (DB::table('employees')->orderBy('id')->get(['id', 'gender', 'role', 'salary']) as $employee) {
            [$role, $salary] = $roles[$employee->id] ?? [$employee->role, $employee->salary];
            DB::table('employees')->where('id', $employee->id)->update($this->employee($employee->gender === 'Female', $role, (int) $salary));
        }
        foreach ([
            ['Accountant', 45000, false], ['Receptionist', 28000, true], ['Librarian', 30000, true], ['Lab Assistant', 28000, false],
            ['Security Guard', 27000, false], ['Security Guard', 27000, false], ['Peon', 24000, false], ['Aya', 23000, true],
        ] as [$role, $salary, $female]) {
            DB::table('employees')->insert($this->employee($female, $role, $salary) + [
                'gender' => $female ? 'Female' : 'Male', 'img_dir' => '', 'img_url' => '', 'created_by' => self::BY, 'created_at' => '2025-03-20 10:00:00', 'updated_at' => '2025-03-20 10:00:00',
            ]);
        }
    }

    private function employee(bool $female, string $role, int $salary): array
    {
        $name = $this->unique(fn () => $this->pick($female ? self::WOMEN : self::MEN) . ' ' . $this->pick(self::SURNAMES));
        $qualification = match (true) {
            in_array($role, ['Security Guard', 'Peon', 'Aya'], true) => $this->pick(['Middle', 'Matric']),
            $role === 'Accountant' => 'M.Com',
            in_array($role, ['Director', 'Administrator'], true) => 'MBA',
            default => $this->pick(['Intermediate', 'B.Com', 'B.A']),
        };

        return [
            'name' => $name, 'role' => $role, 'salary' => $salary, 'religion' => 'Islam', 'qualification' => $qualification,
            'address' => $this->address(), 'phone' => $this->phone(), 'email' => $this->email($name), 'id_card' => $this->cnic($female),
            'date_of_birth' => $this->between('1970-01-01', '2000-12-31'), 'date_of_joining' => $this->between('2015-04-01', '2025-03-15'), 'updated_by' => self::BY,
        ];
    }

    private function academics(): void
    {
        // Class teachers and room for everyone.
        $sections = [
            1 => ['Section A', 'A', 2, 20], 38 => ['Section B', 'B', 19, 20], 40 => ['Section C', 'C', 23, 20], 28 => ['Section A', 'A', 4, 30],
            29 => ['Section A', 'A', 6, 30], 43 => ['Section A', 'A', 1, 25], 30 => ['Section A', 'A', 8, 35], 31 => ['Section A', 'A', 9, 35],
            32 => ['Section A', 'A', 10, 35], 33 => ['Section A', 'A', 11, 35], 34 => ['Section A', 'A', 12, 35], 35 => ['Section A', 'A', 13, 35],
            36 => ['Section A', 'A', 14, 35], 37 => ['Section A', 'A', 15, 35], 41 => ['Section A', 'A', 34, 25], 42 => ['Section B', 'B', 20, 25], 39 => ['Section A', 'A', 33, 30],
        ];
        foreach ($sections as $id => [$name, $nick, $teacher, $capacity]) {
            DB::table('sections')->where('id', $id)->update(['name' => $name, 'nick_name' => $nick, 'teacher_id' => $teacher, 'capacity' => $capacity, 'updated_by' => self::BY]);
            $class = DB::table('sections')->where('id', $id)->value('class_id');
            if ($name === 'Section A') {
                DB::table('classes')->where('id', $class)->update(['teacher_id' => $teacher, 'updated_by' => self::BY]);
            }
        }

        // Test subjects become real ones; the missing classes get a full list.
        DB::table('subjects')->where('id', 132)->update(['name' => 'General Knowledge', 'book' => 'My First General Knowledge (Paramount)']);
        DB::table('subjects')->where('id', 134)->update(['name' => 'Computer Science', 'book' => 'Computer Science for Class IX (Sindh Textbook Board)']);
        DB::table('subjects')->where('id', 133)->update(['name' => 'Computer Science', 'book' => 'Computer Science for Class X (Sindh Textbook Board)']);
        DB::table('subjects')->where('id', 135)->update(['name' => 'Biology', 'book' => 'Biology for Class X (Sindh Textbook Board)', 'examinable' => 1]);
        $board = ['English', 'Urdu', 'Mathematics', 'Physics', 'Chemistry', 'Biology', 'Islamiat', 'Pakistan Studies', 'Sindhi'];
        foreach ([40 => 'IX', 39 => 'X'] as $class => $grade) {
            foreach ($board as $name) {
                if (! DB::table('subjects')->where(['class_id' => $class, 'name' => $name])->exists()) {
                    $this->subject($class, $name, "{$name} for Class {$grade} (Sindh Textbook Board)");
                }
            }
        }
        foreach (['English' => 'New Oxford Modern English Primer B (Oxford)', 'Urdu' => 'Urdu Qaida Barae Prep (Paramount)', 'Mathematics' => 'New Countdown Primer B (Oxford)', 'Islamiat' => 'Islamiat Doem (Gaba)', 'Art & Craft' => 'Coloring Book KG-3 (Gaba)', 'General Knowledge' => 'General Knowledge Primer (Paramount)'] as $name => $book) {
            $this->subject(41, $name, $book);
        }

        foreach (DB::table('subjects')->get(['id', 'name', 'class_id', 'examinable']) as $subject) {
            DB::table('subjects')->where('id', $subject->id)->update([
                'teacher_id' => $this->subjectTeacher((int) $subject->class_id, $subject->name),
                'default_attributes' => $subject->examinable ? json_encode($this->markParts($subject->name, (int) $subject->class_id, true)) : null,
            ]);
        }
    }

    private function subject(int $class, string $name, string $book): void
    {
        DB::table('subjects')->insert(['name' => $name, 'book' => $book, 'examinable' => 1, 'class_id' => $class, 'created_by' => self::BY, 'created_at' => '2025-03-25 09:00:00', 'updated_at' => '2025-03-25 09:00:00']);
    }

    /** The teacher of a subject in a class; $coTeacher picks the assistant's subjects in the Montessori classes. */
    private function subjectTeacher(int $class, string $name, ?int $section = null): int
    {
        $n = strtolower($name);
        $pairs = [1 => [2, 3], 38 => [19, 22], 40 => [23, 28], 28 => [4, 5], 29 => [6, 7], 43 => [1, 29]];
        $sectionOf = [1 => 1, 29 => 28, 30 => 29, 41 => 43];
        if (isset($sectionOf[$class])) {
            [$lead, $co] = $pairs[$section ?? $sectionOf[$class]];

            return preg_match('/urdu|islam|art/', $n) ? $co : $lead;
        }
        $number = [31 => 1, 32 => 2, 33 => 3, 34 => 4, 35 => 5, 36 => 6, 37 => 7, 38 => 8, 40 => 9, 39 => 10][$class];
        if ($number <= 2) {
            return match (true) {
                (bool) preg_match('/urdu|islam/', $n) => 25,
                (bool) preg_match('/computer/', $n) => 27,
                (bool) preg_match('/physical/', $n) => 16,
                (bool) preg_match('/math|science/', $n) => 9,
                str_contains($n, 'evalu') => $number === 1 ? 8 : 9,
                default => 8,
            };
        }

        return match (true) {
            str_contains($n, 'evalu') => [3 => 10, 4 => 11, 5 => 12, 6 => 13, 7 => 14, 8 => 15][$number],
            str_contains($n, 'math') => $number >= 7 ? 20 : 13,
            str_contains($n, 'physics') => 21,
            str_contains($n, 'chemistry') => 33,
            str_contains($n, 'biology') => 32,
            str_contains($n, 'computer') => $number >= 9 ? 34 : 17,
            str_contains($n, 'social') || str_contains($n, 'pakistan') => 10,
            str_contains($n, 'science') => 15,
            str_contains($n, 'islam') => 18,
            str_contains($n, 'urdu') => $number >= 8 ? 31 : 14,
            str_contains($n, 'sindhi') => 26,
            str_contains($n, 'literature') || str_contains($n, 'reader') => 12,
            $number >= 9 => 24,
            default => 11,
        };
    }

    /** @return list<array{name: string, marks: int}> */
    private function markParts(string $subject, int $class, bool $full): array
    {
        $n = strtolower($subject);
        if (str_contains($n, 'evalu')) {
            return [['name' => 'Conduct', 'marks' => $full ? 50 : 25], ['name' => 'Class work', 'marks' => $full ? 50 : 25]];
        }
        if (! $full) {
            return [['name' => 'Written', 'marks' => 50]];
        }

        return match (true) {
            (bool) preg_match('/computer|physics|chemistry|biology/', $n) => [['name' => 'Theory', 'marks' => 75], ['name' => 'Practical', 'marks' => 25]],
            str_contains($n, 'art') => [['name' => 'Class work', 'marks' => 100]],
            in_array($class, [1, 29, 30, 41], true) => [['name' => 'Written', 'marks' => 60], ['name' => 'Oral', 'marks' => 40]],
            (bool) preg_match('/english|urdu|sindhi/', $n) => [['name' => 'Written', 'marks' => 80], ['name' => 'Oral', 'marks' => 20]],
            default => [['name' => 'Written', 'marks' => 100]],
        };
    }

    // ---- 3. Guardians and students --------------------------------------------------------------

    private function people(): void
    {
        // Every guardian becomes a made-up family.
        $relations = [];
        foreach (DB::table('guardians')->orderBy('id')->pluck('id') as $id) {
            $relations[$id] = $this->family((int) $id);
        }

        // The students who are here now, in their 2025-2026 class.
        $rows = DB::table('students')->orderBy('id')->get();
        foreach ($rows as $row) {
            $class = (int) $row->class_id;
            $section = (int) $row->section_id;
            if ($row->active && (int) $row->session_id !== self::SESSION_25) {
                if ($class === 39) { // the one Grade X student repeats Grade IX in 2025-2026, so they can move up
                    [$class, $section] = [40, 41];
                }
                DB::table('academic_session_history')->insert(['student_id' => $row->id, 'academic_session_id' => self::SESSION_25, 'class_id' => $class, 'created_by' => self::BY, 'created_at' => '2025-04-01 09:00:00']);
            }
            // Students who left years ago get an age that fits the year they left.
            $year = $row->active ? 2025 : (int) DB::table('academic_sessions')->where('id', $row->session_id)->selectRaw('YEAR(start) y')->value('y');
            $details = $this->studentDetails((int) $row->id, (int) $row->guardian_id, $row->gender, $class, $year, null, $relations[$row->guardian_id]);
            if (! $row->active) {
                $details['date_of_leaving'] = $row->date_of_leaving ?: "{$year}-12-15";
                $details['cause_of_leaving'] = $row->cause_of_leaving ?: 'Family moved to another city';
            }
            DB::table('students')->where('id', $row->id)->update($details + [
                'class_id' => $class, 'section_id' => $section, 'session_id' => $row->active ? self::SESSION_25 : $row->session_id,
                'receipt_no' => $row->receipt_no ?: (string) mt_rand(1200, 4800), 'created_at' => $row->created_at ?: $details['date_of_admission'] . ' 09:30:00', 'updated_by' => self::BY,
            ]);
            if ($row->active) {
                $this->remember((int) $row->id, $class, $details['date_of_admission'], null, (int) $row->guardian_id, $row->gender);
            }
        }

        // 2025-2026 admissions; four of them leave during the year.
        $new25 = $this->admit([1 => 15, 29 => 4, 41 => 8, 39 => 10, 32 => 3], 2025, self::SESSION_25);
        $leaving = array_slice($this->shuffled(array_filter($new25, fn ($id) => $this->students[$id]['class25'] !== 39)), 0, 4);
        foreach ($leaving as $i => $id) {
            $this->leave($id, ['2025-10-17', '2025-11-28', '2026-01-23', '2026-02-13'][$i]);
        }
        // Grade X finishes school.
        foreach ($this->students as $id => $student) {
            if ($student['class25'] === 39) {
                $this->leave($id, '2026-03-31', 'Completed Matriculation');
            }
        }

        $this->promote();

        // 2026-2027 admissions; six students leave so far.
        $this->admit([1 => 15, 29 => 3, 30 => 2, 41 => 8, 31 => 5, 33 => 3, 37 => 4, 40 => 2, 39 => 3], 2026, $this->session26);
        $here = array_keys(array_filter($this->students, fn ($s) => $s['class26'] && ! $s['to']));
        foreach (array_slice($this->shuffled($here), 0, 6) as $i => $id) {
            $this->leave($id, ['2026-08-21', '2026-09-18', '2026-10-09', '2026-10-30', '2026-11-20', '2026-12-04'][$i]);
        }
    }

    private function family(int $id): string
    {
        $surname = $this->pick(self::SURNAMES);
        $father = $this->unique(fn () => $this->pick(self::MEN) . ' ' . $surname);
        $relation = $this->chance(88) ? 'Father' : 'Mother';
        $name = $relation === 'Father' ? $father : $this->unique(fn () => $this->pick(self::WOMEN) . ' ' . $surname);
        $this->families[$id] = ['surname' => $surname, 'father' => $father, 'jitter' => mt_rand(5, 330), 'address' => $this->address(), 'phone' => $this->phone()];
        DB::table('guardians')->where('id', $id)->update([
            'name' => $name, 'phone' => $this->families[$id]['phone'], 'email' => $this->email($name), 'address' => $this->families[$id]['address'],
            'profession' => $relation === 'Mother' ? $this->pick(['Housewife', 'School Teacher', 'Nurse', 'Doctor', 'Bank Officer']) : $this->pick(self::JOBS),
            'income' => (string) (mt_rand(9, 50) * 5000), 'updated_by' => self::BY,
        ]);

        return $relation;
    }

    private function studentDetails(int $id, int $guardian, string $gender, int $class, int $year, ?string $admitted, string $relation): array
    {
        $family = $this->families[$guardian];
        $female = $gender === 'Female';
        $name = $this->unique(fn () => $this->pick($female ? self::GIRLS : self::BOYS) . ' ' . ($this->chance(35) ? explode(' ', $family['father'])[0] : $family['surname']), 60)
            ?? $this->unique(fn () => ($female ? 'Syeda ' : 'Muhammad ') . $this->pick($female ? self::GIRLS : self::BOYS) . ' ' . $family['surname']);
        $grade = $this->grade($class);
        // Brothers and sisters share a birthday, so those a class apart are a year apart and those in one class are twins.
        $birth = CarbonImmutable::create($year, 4, 1)->subYears($grade + 5)->subDays($family['jitter']);
        if (! $admitted) {
            $first = $birth->year + 4;
            $admitted = $first >= $year ? ($year - 1) . '-04-' . sprintf('%02d', mt_rand(3, 25)) : $this->weekday($this->between(mt_rand($first, $year - 1) . '-04-02', '', 25));
            if ($admitted <= $birth->addYears(3)->toDateString()) {
                $admitted = $birth->addYears(3)->addDays(10)->min(CarbonImmutable::create($year, 3, 25))->toDateString();
            }
        }

        return [
            'name' => $name, 'father_name' => $family['father'], 'guardian_relation' => $relation, 'gender' => $gender, 'religion' => 'Islam',
            'date_of_birth' => $birth->toDateString(), 'place_of_birth' => $this->pick(['Karachi', 'Karachi', 'Karachi', 'Karachi', 'Hyderabad', 'Lahore', 'Sukkur']),
            'address' => $family['address'], 'phone' => $family['phone'], 'email' => $this->email($name),
            'date_of_admission' => $admitted, 'date_of_enrolled' => $admitted,
            'last_school' => $grade <= -1 ? 'None (first school)' : $this->pick(self::SCHOOLS), 'seeking_class' => $this->className($class),
        ];
    }

    /** @param array<int, int> $perClass @return list<int> */
    private function admit(array $perClass, int $year, int $session): array
    {
        $relationOf = [];
        $ids = [];
        $siblings = $this->shuffled(array_keys($this->families));
        $prefix = DB::table('classes')->pluck('prifix', 'id');
        foreach ($perClass as $class => $count) {
            for ($i = 0; $i < $count; $i++) {
                // One in four is a brother or sister of a student already here.
                if ($this->chance(25) && $siblings) {
                    $guardian = array_pop($siblings);
                    $relationOf[$guardian] = DB::table('students')->where('guardian_id', $guardian)->value('guardian_relation') ?: 'Father';
                } else {
                    $guardian = DB::table('guardians')->insertGetId(['name' => '-', 'created_by' => self::BY, 'created_at' => "{$year}-04-01 09:00:00", 'updated_at' => "{$year}-04-01 09:00:00"]);
                    $relationOf[$guardian] = $this->family($guardian);
                }
                $date = $this->weekday($this->chance(75) ? $this->between("{$year}-04-03", "{$year}-04-24") : $this->between("{$year}-08-03", "{$year}-08-28"));
                $gender = $this->chance(52) ? 'Male' : 'Female';
                $section = match (true) {
                    $class === 1 && $year === 2026 => [1, 38, 40][$i % 3],
                    $class === 40 => [41, 42][$i % 2],
                    default => (int) DB::table('sections')->where('class_id', $class)->orderBy('id')->value('id'),
                };
                $nick = DB::table('sections')->where('id', $section)->value('nick_name');
                $id = DB::table('students')->insertGetId([
                    'class_id' => $class, 'section_id' => $section, 'session_id' => $session, 'name' => '-', 'father_name' => '-', 'guardian_id' => $guardian,
                    'gr_no' => $prefix[$class] . $nick . '-' . $this->gr++, 'gender' => $gender, 'guardian_relation' => '-', 'date_of_enrolled' => $date,
                    'tuition_fee' => 0, 'net_amount' => 0, 'discount' => 0, 'total_amount' => 0, 'late_fee' => 0, 'active' => 1, 'receipt_no' => (string) mt_rand(5000, 9800),
                    'created_by' => self::BY, 'created_at' => "{$date} 10:15:00", 'updated_at' => "{$date} 10:15:00",
                ]);
                DB::table('students')->where('id', $id)->update($this->studentDetails($id, $guardian, $gender, $class, $year, $date, $relationOf[$guardian]));
                DB::table('academic_session_history')->insert(['student_id' => $id, 'academic_session_id' => $session, 'class_id' => $class, 'created_by' => self::BY, 'created_at' => "{$date} 10:15:00"]);
                $this->remember($id, $class, $date, $year === 2025 ? '25' : '26', $guardian, $gender);
                $ids[] = $id;
            }
        }

        return $ids;
    }

    private function remember(int $id, int $class, string $from, ?string $new, int $guardian, string $gender): void
    {
        $this->students[$id] = [
            'id' => $id, 'class25' => $new === '26' ? null : $class, 'class26' => $new === '26' ? $class : null, 'from' => $from, 'to' => null,
            'ability' => max(38.0, min(95.0, $this->normal(69, 12))), 'attend' => max(0.78, min(0.99, $this->normal(0.935, 0.035))),
            'payer' => $this->weighted(['good' => 80, 'late' => 14, 'weak' => 6]), 'new' => $new, 'guardian' => $guardian, 'gender' => $gender,
        ];
    }

    private function leave(int $id, string $date, ?string $cause = null): void
    {
        $this->students[$id]['to'] = $date;
        DB::table('students')->where('id', $id)->update([
            'active' => 0, 'date_of_leaving' => $date, 'updated_by' => self::BY,
            'cause_of_leaving' => $cause ?? $this->pick(['Family moved to another city', 'Transferred to a school closer to home', 'Financial reasons', 'Family moved abroad']),
        ]);
    }

    /** The move of 1 April 2026, as PromotionController::store does it: class, section, session and a history row; the GR number stays. */
    private function promote(): void
    {
        $firstSection = DB::table('sections')->orderByDesc('id')->pluck('id', 'class_id');
        $gradeNine = 0;
        foreach ($this->students as $id => $student) {
            if ($student['to']) {
                continue;
            }
            $class = self::NEXT[$student['class25']];
            $section = $class === 40 ? [41, 42][$gradeNine++ % 2] : (int) $firstSection[$class];
            DB::table('students')->where('id', $id)->update(['class_id' => $class, 'section_id' => $section, 'session_id' => $this->session26, 'updated_by' => self::BY]);
            DB::table('academic_session_history')->insert(['student_id' => $id, 'academic_session_id' => $this->session26, 'class_id' => $class, 'created_by' => self::BY, 'created_at' => '2026-04-01 09:00:00']);
            $this->students[$id]['class26'] = $class;
        }
    }

    // ---- 4. Attendance --------------------------------------------------------------------------

    private function attendance(): void
    {
        $days = ['25' => $this->schoolDays('2025-04-01', '2026-03-31'), '26' => $this->schoolDays('2026-04-01', '2027-03-31')];
        $reasons = ['Fever and flu', 'Family wedding', 'Stomach infection', 'Out of city with parents', 'Dental appointment', 'Dengue, doctor advised rest', 'Death in the family', 'Umrah with parents'];
        $staffReasons = ['Sick leave', 'Casual leave', 'Family wedding', 'Medical appointment', 'Urgent work at home'];

        foreach ($days as $year => $list) {
            $here = array_keys(array_filter($this->students, fn ($s) => $s['class' . $year] && ! $s['to']));
            foreach (array_slice($this->shuffled($here), 0, 40) as $id) {
                $from = $this->pick(array_values(array_filter($list, fn ($day) => $day >= $this->students[$id]['from'])));
                $this->addLeave('student', $id, $from, mt_rand(0, 3), $this->pick($reasons));
            }
            foreach (array_slice($this->shuffled(range(1, 34)), 0, 14) as $id) {
                $this->addLeave('teacher', $id, $this->pick($list), mt_rand(0, 2), $this->pick($staffReasons));
            }
            foreach (array_slice($this->shuffled(DB::table('employees')->where('id', '>', 1)->pluck('id')->all()), 0, 6) as $id) {
                $this->addLeave('employee', (int) $id, $this->pick($list), mt_rand(0, 2), $this->pick($staffReasons));
            }
        }
        // Someone away today, and leave asked for in January.
        $free = fn (string $type, array $ids) => $this->shuffled(array_filter($ids, fn ($id) => empty($this->leaves[$type][$id])));
        $now = array_keys(array_filter($this->students, fn ($s) => $s['class26'] && ! $s['to']));
        foreach (array_slice($free('student', $now), 0, 4) as $i => $id) {
            $this->addLeave('student', $id, $i < 2 ? $this->today->subDay()->toDateString() : $this->today->addDays(9 + $i * 3)->toDateString(), 2, $this->pick($reasons));
        }
        foreach (array_slice($free('teacher', range(1, 34)), 0, 2) as $i => $id) {
            $this->addLeave('teacher', $id, $i ? $this->today->addDays(14)->toDateString() : $this->today->toDateString(), 1, $this->pick($staffReasons));
        }

        $rows = [];
        $add = function (string $type, int $id, string $day, float $rate) use (&$rows) {
            $leave = $this->leaves[$type][$id][$day] ?? null;
            $rows[] = ["{$type}_id" => $id, 'leave_id' => $leave, 'status' => $leave ? 0 : (int) (mt_rand(0, 9999) < $rate * 10000), 'date' => $day, 'user_id' => self::BY, 'created_at' => "{$day} 08:25:00", 'updated_at' => "{$day} 08:25:00"]
                + ($type === 'student' ? ['created_by' => self::BY] : []);
            if (count($rows) >= 1500) {
                DB::table("{$type}_attendances")->insert($rows);
                $rows = [];
            }
        };
        foreach ($this->students as $id => $student) {
            foreach ($days as $year => $list) {
                if (! $student['class' . $year]) {
                    continue;
                }
                foreach ($list as $day) {
                    if ($day >= $student['from'] && (! $student['to'] || $day <= $student['to'])) {
                        $add('student', $id, $day, $student['attend'] - (CarbonImmutable::parse($day)->isFriday() ? 0.02 : 0));
                    }
                }
            }
        }
        DB::table('student_attendances')->insert($rows);
        foreach (['teacher' => range(1, 34), 'employee' => DB::table('employees')->where('id', '>', 1)->pluck('id')->all()] as $type => $ids) {
            $rows = [];
            foreach ($ids as $id) {
                $rate = max(0.92, min(0.995, $this->normal(0.965, 0.015)));
                foreach (array_merge(...array_values($days)) as $day) {
                    $add($type, (int) $id, $day, $rate);
                }
            }
            DB::table("{$type}_attendances")->insert($rows);
        }
    }

    private function addLeave(string $type, int $id, string $from, int $more, string $why): void
    {
        $to = CarbonImmutable::parse($from)->addDays($more)->toDateString();
        $taken = $this->leaves[$type][$id] ?? [];
        for ($day = CarbonImmutable::parse($from); $day->toDateString() <= $to; $day = $day->addDay()) {
            if (isset($taken[$day->toDateString()])) {
                return; // two leaves of one person cannot cover the same day
            }
        }
        $leave = DB::table('attendance_leaves')->insertGetId([
            'person_type' => $type, 'person_id' => $id, 'from_date' => $from, 'to_date' => $to, 'remarks' => $why, 'created_by' => self::BY,
            'created_at' => min($from, $this->today->toDateString()) . ' 08:00:00', 'updated_at' => min($from, $this->today->toDateString()) . ' 08:00:00',
        ]);
        for ($day = CarbonImmutable::parse($from); $day->toDateString() <= $to; $day = $day->addDay()) {
            $this->leaves[$type][$id][$day->toDateString()] = $leave;
        }
    }

    /** @return list<string> weekdays the school was open, up to today; June and July are the summer break */
    private function schoolDays(string $start, string $end): array
    {
        $days = [];
        $last = min($end, $this->today->toDateString());
        for ($day = CarbonImmutable::parse($start); $day->toDateString() <= $last; $day = $day->addDay()) {
            if (! $day->isWeekend() && ! in_array($day->month, [6, 7], true) && ! in_array($day->toDateString(), self::HOLIDAYS, true)) {
                $days[] = $day->toDateString();
            }
        }

        return $days;
    }

    // ---- 5. Fees --------------------------------------------------------------------------------

    private function fees(): void
    {
        // What new admissions start with: the yearly and admission fees are charged once, not every month.
        app(TenantSettings::class)->put('feeses', [
            'compulsory' => ['tuition_fee' => self::TUITION[0][1], 'late_fee' => 200],
            'additional_fee' => json_encode([
                ['fee_name' => 'Admission Fee', 'amount' => 9000, 'active' => 1, 'onetime' => 1],
                ['fee_name' => 'Annual Charges', 'amount' => 3500, 'active' => 1, 'onetime' => 1],
                ['fee_name' => 'Computer Lab Fee', 'amount' => 300, 'active' => 0, 'onetime' => 0],
            ]),
        ]);

        $creator = app(InvoiceCreator::class);
        $order = [];
        $discounts = [];
        foreach ($this->students as $id => $student) {
            $order[$student['guardian']] = ($order[$student['guardian']] ?? 0) + 1;
            $discounts[$id] = match (true) {
                $order[$student['guardian']] === 2 => 500,
                $order[$student['guardian']] > 2 => 1000,
                $this->chance(4) => 2000, // hardship
                default => 0,
            };
        }

        $models = Student::query()->whereIn('id', array_keys($this->students))->get()->keyBy('id');
        $taken = DB::table('invoice_months')->where('month', '>=', '2025-04-01')->get(['student_id', 'month'])->mapWithKeys(fn ($row) => ["{$row->student_id} {$row->month}" => true]);
        $unpaidThisMonth = [];

        for ($month = CarbonImmutable::parse('2025-04-01'); $month <= $this->today; $month = $month->addMonth()) {
            $year = $month->toDateString() < '2026-04-01' ? '25' : '26';
            foreach ($this->students as $id => $student) {
                $class = $student['class' . $year];
                if (! $class || $student['from'] > $month->endOfMonth()->toDateString() || ($student['to'] && $student['to'] < $month->addDays(9)->toDateString())) {
                    continue;
                }
                $model = $models[$id];
                $isFirst = $student['new'] === $year && ! isset($student['billed']);
                if ($month->month === 4 || $isFirst) {
                    $this->setFees($model, $class, $year, $discounts[$id], $isFirst);
                    $this->students[$id]['billed'] = true;
                }
                if (isset($taken["{$id} {$month->toDateString()}"])) {
                    continue; // the app never invoices a month twice
                }

                $issue = max($month->toDateString(), $isFirst ? $student['from'] : '');
                $due = max($month->addDays(9)->toDateString(), CarbonImmutable::parse($issue)->addDays(7)->toDateString());
                $invoice = $creator->create($model, [$month->toDateString()], $issue, $due, self::BY);
                $net = (int) $invoice->net_amount;
                [$paid, $on] = $this->payment($student['payer'], $net, (int) $invoice->late_fee, $issue, $due, $month, (int) $model->tuition_fee);
                if (! $paid && $month->isSameMonth($this->today)) {
                    $unpaidThisMonth[] = [$invoice->id, $net + (int) $invoice->late_fee];
                }
                DB::table('invoice_master')->where('id', $invoice->id)->update([
                    'payment_month' => $month->toDateString(), 'paid_amount' => $paid, 'date_of_payment' => $on ?? '0000-00-00',
                    'payment_type' => $paid ? $this->pick(['Chalan', 'Chalan', 'Chalan', 'Cash']) : '', 'updated_by' => $paid ? self::BY : null, 'updated_at' => ($on ?? $issue) . ' 11:00:00',
                ]);
            }
        }
        // A few parents paid today, so "collected today" has something to show.
        foreach (array_slice($unpaidThisMonth, 0, 4) as [$id, $amount]) {
            DB::table('invoice_master')->where('id', $id)->update(['paid_amount' => $amount, 'date_of_payment' => $this->today->toDateString(), 'payment_type' => 'Cash', 'updated_by' => self::BY]);
        }
    }

    private function setFees(Student $student, int $class, string $year, int $discount, bool $admission): void
    {
        $level = match (true) {
            $this->grade($class) <= 0 => 0, $this->grade($class) <= 5 => 1, $this->grade($class) <= 8 => 2, default => 3,
        };
        $tuition = self::TUITION[$year === '25' ? self::SESSION_25 : 0][$level];
        $fees = [['Annual Charges', $year === '25' ? 3000 : 3500, 1]];
        if ($admission) {
            $fees[] = ['Admission Fee', $year === '25' ? 8000 : 9000, 1];
        }
        if ($level >= 2) {
            $fees[] = ['Computer Lab Fee', 300, 0];
        }
        DB::table('additional_fees')->where('student_id', $student->id)->delete();
        foreach ($fees as [$name, $amount, $once]) {
            DB::table('additional_fees')->insert(['student_id' => $student->id, 'fee_name' => $name, 'amount' => $amount, 'onetime' => $once, 'active' => 1, 'created_at' => $year === '25' ? '2025-04-01' : '2026-04-01', 'updated_at' => $year === '25' ? '2025-04-01' : '2026-04-01']);
        }
        $total = $tuition + array_sum(array_column($fees, 1));
        $student->forceFill(['tuition_fee' => $tuition, 'late_fee' => 200, 'discount' => $discount, 'total_amount' => $total, 'net_amount' => $total - $discount])->save();
        $student->load('AdditionalFee');
    }

    /** @return array{0: int, 1: ?string} amount paid and the day */
    private function payment(string $payer, int $net, int $lateFee, string $issue, string $due, CarbonImmutable $month, int $tuition): array
    {
        if ($net <= 0) {
            return [0, null];
        }
        $how = $this->weighted(match ($payer) {
            'good' => ['time' => 93, 'late' => 5, 'none' => 2],
            'late' => ['time' => 40, 'late' => 42, 'part' => 10, 'none' => 8],
            default => ['time' => 25, 'late' => 25, 'part' => 25, 'none' => 25],
        });
        if ($net > $tuition * 3 && $this->chance(70)) {
            $how = 'time'; // the office calls once a few months pile up
        }
        if ($how === 'none') {
            return [0, null];
        }
        $end = $month->endOfMonth()->toDateString();
        $on = $how === 'late' ? $this->between(CarbonImmutable::parse($due)->addDay()->toDateString(), max($end, CarbonImmutable::parse($due)->addDay()->toDateString())) : $this->between($issue, $due);
        $day = CarbonImmutable::parse($on);
        if ($day->isWeekend()) {
            $friday = $day->previous(CarbonImmutable::FRIDAY)->toDateString();
            $on = $friday > ($how === 'late' ? $due : $issue) ? $friday : $on;
        }
        if ($on > $this->today->toDateString()) {
            return [0, null];
        }

        return [match ($how) {
            'late' => $net + $lateFee,
            'part' => max(500, (int) (round($net * mt_rand(40, 80) / 100 / 100) * 100)),
            default => $net,
        }, $on];
    }

    // ---- 6. Exams and quizzes -------------------------------------------------------------------

    private function exams(): void
    {
        DB::table('exams')->where('id', 7)->update(['name' => 'First Assessment 2025', 'description' => 'Written tests in all subjects', 'start_date' => '2025-10-06', 'end_date' => '2025-10-15', 'updated_by' => self::BY]);
        $add = fn (int $session, int $kind, string $name, string $about, string $from, string $to) => DB::table('exams')->insertGetId([
            'category_id' => $kind, 'academic_session_id' => $session, 'name' => $name, 'description' => $about, 'start_date' => $from, 'end_date' => $to, 'active' => 1,
            'created_by' => self::BY, 'created_at' => "{$from} 09:00:00", 'updated_at' => "{$from} 09:00:00",
        ]);
        $annual = $add(self::SESSION_25, 2, 'Annual Examination 2026', 'Full syllabus, with orals and practicals', '2026-03-02', '2026-03-13');
        $first = $add($this->session26, 1, 'First Assessment 2026', 'Written tests in all subjects', '2026-09-07', '2026-09-16');
        $term = $add($this->session26, 2, 'First Term Examination 2026', 'Half of the syllabus, with orals and practicals', '2026-12-01', '2026-12-11');

        $this->marks(7, '25', '2025-10-06', '2025-10-20', false);
        $this->marks($annual, '25', '2026-03-02', '2026-03-18', true);
        $this->marks($first, '26', '2026-09-07', '2026-09-21', false);
        $this->marks($term, '26', '2026-12-01', '2026-12-18', true);
    }

    private function marks(int $exam, string $year, string $start, string $entered, bool $full): void
    {
        $stamp = ['created_by' => self::BY, 'created_at' => "{$entered} 12:00:00", 'updated_at' => "{$entered} 12:00:00"];
        foreach (self::ORDER as $class) {
            $here = array_filter($this->students, fn ($s) => $s['class' . $year] === $class && $s['from'] <= $start && (! $s['to'] || $s['to'] >= $start));
            if (! $here) {
                continue;
            }
            $results = [];
            $totals = array_fill_keys(array_keys($here), 0);
            $outOf = 0;
            foreach (DB::table('subjects')->where(['class_id' => $class, 'examinable' => 1])->orderBy('id')->get(['id', 'name']) as $subject) {
                $parts = $this->markParts($subject->name, $class, $full);
                $max = array_sum(array_column($parts, 'marks'));
                $outOf += $max;
                $sheet = DB::table('subject_result_attributes')->insertGetId(['subject_id' => $subject->id, 'exam_id' => $exam, 'class_id' => $class, 'total_marks' => $max, 'attributes' => json_encode($parts), 'created_at' => "{$entered} 12:00:00", 'updated_at' => "{$entered} 12:00:00"]);
                $hard = $this->normal(0, 4);
                foreach ($here as $id => $student) {
                    $absent = $this->chance(1);
                    $marks = array_map(function ($part) use ($student, $hard, $absent) {
                        $easy = in_array($part['name'], ['Oral', 'Practical', 'Conduct', 'Class work'], true) ? 8 : 0;
                        $percent = max(18, min(99, $student['ability'] + $hard + $easy + $this->normal(0, 7)));

                        return ['name' => $part['name'], 'marks' => $absent ? 0 : (int) round($part['marks'] * $percent / 100), 'attendance' => ! $absent];
                    }, $parts);
                    $sum = array_sum(array_column($marks, 'marks'));
                    $totals[$id] += $sum;
                    $results[] = ['exam_id' => $exam, 'subject_id' => $subject->id, 'subject_result_attribute_id' => $sheet, 'student_id' => $id, 'obtain_marks' => json_encode($marks), 'total_obtain_marks' => $sum] + $stamp;
                }
            }
            arsort($totals);
            $remarks = [];
            $rank = 0;
            $place = 0;
            $previous = null;
            foreach ($totals as $id => $total) {
                $place++;
                $rank = $total === $previous ? $rank : $place;
                $previous = $total;
                $remarks[$id] = DB::table('exam_remarks')->insertGetId(['exam_id' => $exam, 'student_id' => $id, 'class_id' => $class, 'rank' => $rank, 'remarks' => $this->remark($total / $outOf * 100)] + $stamp);
            }
            foreach (array_chunk($results, 500) as $chunk) {
                DB::table('student_results')->insert(array_map(fn ($row) => $row + ['exam_remark_id' => $remarks[$row['student_id']]], $chunk));
            }
        }
    }

    private function remark(float $percent): string
    {
        return $this->pick(match (true) {
            $percent >= 80 => ['Excellent result. Keep it up!', 'Outstanding work this term.', 'Very bright and hard-working.'],
            $percent >= 65 => ['Good result, can do even better.', 'Works well in class.', 'Good effort; revise mathematics daily.'],
            $percent >= 50 => ['Satisfactory. Needs regular revision.', 'Can improve with more practice at home.', 'Should take more interest in reading.'],
            default => ['Needs extra attention at home and school.', 'Weak in most subjects; parents are asked to meet the class teacher.', 'Must work much harder next term.'],
        });
    }

    private function quizzes(): void
    {
        $titles = ['Chapter 1 quiz', 'Chapter 2 quiz', 'Chapter 3 quiz', 'Vocabulary test', 'Surprise test', 'Weekly test', 'Revision quiz', 'Oral questions'];
        foreach (['25' => [self::SESSION_25, $this->schoolDays('2025-04-28', '2026-02-20')], '26' => [$this->session26, $this->schoolDays('2026-04-28', '2027-02-20')]] as $year => [$session, $days]) {
            for ($i = 0; $i < 40; $i++) {
                $class = self::ORDER[$i % count(self::ORDER)];
                $date = $this->pick($days);
                $here = array_filter($this->students, fn ($s) => $s['class' . $year] === $class && $s['from'] <= $date && (! $s['to'] || $s['to'] >= $date));
                $subject = $this->pick(DB::table('subjects')->where(['class_id' => $class, 'examinable' => 1])->where('name', 'not like', '%Evalu%')->where('name', 'not like', 'Art%')->get(['name', 'teacher_id'])->all());
                if (! $here) {
                    continue;
                }
                $total = $this->pick([10, 15, 20, 25]);
                $quiz = (string) Str::uuid();
                $stamp = ['created_at' => "{$date} 13:00:00", 'updated_at' => "{$date} 13:00:00"];
                DB::table('quizzes')->insert(['id' => $quiz, 'title' => "{$subject->name}: {$this->pick($titles)}", 'class_id' => $class, 'section_id' => null, 'academic_session_id' => $session, 'date' => $date, 'teacher_id' => $subject->teacher_id, 'total_marks' => (string) $total] + $stamp);
                $rows = [];
                foreach ($here as $id => $student) {
                    $present = ! $this->chance(6);
                    $marks = round(2 * $total * max(15, min(100, $student['ability'] + $this->normal(3, 11))) / 100) / 2;
                    $rows[] = ['id' => (string) Str::uuid(), 'quiz_id' => $quiz, 'student_id' => $id, 'obtain_marks' => $present ? (string) $marks : '0', 'present' => (int) $present] + $stamp;
                }
                DB::table('quiz_result')->insert($rows);
            }
        }
    }

    // ---- 7. Timetable ---------------------------------------------------------------------------

    /** One Monday-Friday week for every section. Each day is an edge colouring of sections × teachers, so nobody clashes. */
    private function timetable(): void
    {
        DB::table('routines')->delete();
        $days = ['Monday' => 6, 'Tuesday' => 6, 'Wednesday' => 6, 'Thursday' => 6, 'Friday' => 5];
        $long = [['8:00 AM', '8:40 AM'], ['8:40 AM', '9:20 AM'], ['9:20 AM', '10:00 AM'], ['10:30 AM', '11:10 AM'], ['11:10 AM', '11:50 AM'], ['11:50 AM', '12:30 PM']];
        $friday = [['8:00 AM', '8:35 AM'], ['8:35 AM', '9:10 AM'], ['9:10 AM', '9:45 AM'], ['10:15 AM', '10:50 AM'], ['10:50 AM', '11:25 AM']];
        $sections = DB::table('sections')->orderBy('id')->get(['id', 'class_id']);
        $subjects = DB::table('subjects')->where('name', 'not like', '%Evalu%')
            ->whereNot(fn ($query) => $query->where('class_id', 38)->where('examinable', 0)->where('name', '<>', 'English Reader'))
            ->get(['id', 'name', 'class_id'])->groupBy('class_id');

        for ($try = 0; $try < 200; $try++) {
            $plan = $this->weekPlan($sections, $subjects, $days);
            if ($plan) {
                break;
            }
        }
        if (empty($plan)) {
            throw new RuntimeException('No timetable without clashes was found.');
        }

        $rows = [];
        foreach ($days as $day => $periods) {
            $sectionSlots = [];
            $teacherSlots = [];
            $lessons = $this->shuffled($plan[$day]);
            foreach ($lessons as $lesson) {
                $this->place($lesson, $sectionSlots, $teacherSlots, $periods);
            }
            foreach ($sectionSlots as $section => $slots) {
                foreach ($slots as $period => $lesson) {
                    [$from, $to] = ($day === 'Friday' ? $friday : $long)[$period];
                    $rows[] = ['class_id' => $lesson['class'], 'section_id' => $section, 'subject_id' => $lesson['subject'], 'teacher_id' => $lesson['teacher'], 'day' => $day, 'from_time' => $from, 'to_time' => $to, 'created_by' => self::BY, 'created_at' => '2026-04-01 09:00:00', 'updated_at' => '2026-04-01 09:00:00'];
                }
            }
        }
        DB::table('routines')->insert($rows);
    }

    private function weekPlan($sections, $subjects, array $days): ?array
    {
        $plan = array_fill_keys(array_keys($days), []);
        $load = [];
        foreach ($this->shuffled($sections->all()) as $section) {
            $weights = [];
            foreach ($subjects[$section->class_id] as $subject) {
                $n = strtolower($subject->name);
                $weights[$subject->id] = match (true) {
                    str_contains($n, 'reader'), str_contains($n, 'gram'), str_contains($n, 'work'), str_contains($n, 'physical') => 1,
                    $n === 'urdu' && $section->class_id >= 31 && $section->class_id <= 38 => 4,
                    str_contains($n, 'math'), $n === 'english', $n === 'urdu' => 5,
                    str_contains($n, 'literature') => 3,
                    str_contains($n, 'english') => 4,
                    str_contains($n, 'computer'), str_contains($n, 'sindhi'), str_contains($n, 'pakistan'), str_contains($n, 'islam'), str_contains($n, 'social') => 2,
                    default => 3,
                };
            }
            $need = array_sum($days);
            while (($sum = array_sum($weights)) !== $need) {
                $sum > $need ? arsort($weights) : asort($weights);
                $key = array_key_first($weights);
                $weights[$key] += $sum > $need ? -1 : 1;
                if ($weights[$key] > count($days)) {
                    return null;
                }
            }
            $left = $days;
            arsort($weights);
            foreach ($weights as $subjectId => $count) {
                $name = $subjects[$section->class_id]->firstWhere('id', $subjectId)->name;
                $teacher = $this->subjectTeacher((int) $section->class_id, $name, (int) $section->id);
                $open = array_filter(array_keys($days), fn ($day) => $left[$day] > 0 && ($load[$day][$teacher] ?? 0) < $days[$day]);
                $open = $this->shuffled($open);
                usort($open, fn ($a, $b) => $left[$b] <=> $left[$a]);
                if (count($open) < $count) {
                    return null;
                }
                foreach (array_slice($open, 0, $count) as $day) {
                    $left[$day]--;
                    $load[$day][$teacher] = ($load[$day][$teacher] ?? 0) + 1;
                    $plan[$day][] = ['section' => (int) $section->id, 'class' => (int) $section->class_id, 'subject' => $subjectId, 'teacher' => $teacher];
                }
            }
        }

        return $plan;
    }

    /** Puts a lesson in a period free for both; when none is, swaps two periods along the chain of lessons that blocks it (Kőnig). */
    private function place(array $lesson, array &$sections, array &$teachers, int $periods): void
    {
        $all = range(0, $periods - 1);
        $s = $lesson['section'];
        $t = $lesson['teacher'];
        $freeS = array_values(array_diff($all, array_keys($sections[$s] ?? [])));
        $freeT = array_values(array_diff($all, array_keys($teachers[$t] ?? [])));
        $both = array_values(array_intersect($freeS, $freeT));
        if (! $both) {
            [$a, $b] = [$freeS[0], $freeT[0]];
            // From the teacher: their lesson in $a moves to $b, which may push that section's lesson in $b to $a, and so on.
            $chain = [];
            $atTeacher = true;
            $node = $t;
            $period = $a;
            while ($found = ($atTeacher ? $teachers : $sections)[$node][$period] ?? null) {
                $chain[] = [$found, $period];
                $node = $atTeacher ? $found['section'] : $found['teacher'];
                $atTeacher = ! $atTeacher;
                $period = $period === $a ? $b : $a;
            }
            foreach ($chain as [$item, $was]) {
                unset($sections[$item['section']][$was], $teachers[$item['teacher']][$was]);
            }
            foreach ($chain as [$item, $was]) {
                $now = $was === $a ? $b : $a;
                $sections[$item['section']][$now] = $item;
                $teachers[$item['teacher']][$now] = $item;
            }
            $both = [$a];
        }
        $period = $this->pick($both);
        if (isset($sections[$s][$period]) || isset($teachers[$t][$period])) {
            throw new RuntimeException('Timetable clash.');
        }
        $sections[$s][$period] = $lesson;
        $teachers[$t][$period] = $lesson;
    }

    // ---- 8. Finance, stock, library -------------------------------------------------------------

    private function finance(): void
    {
        $teachers = (int) DB::table('teachers')->sum(DB::raw('CAST(salary AS UNSIGNED)'));
        $support = (int) DB::table('employees')->where('id', '>', 1)->sum('salary');
        $rows = [];
        $add = function (string $type, string $what, int $amount, CarbonImmutable $date) use (&$rows) {
            if ($date <= $this->today) {
                $rows[] = ['type' => $type, 'description' => $what, 'amount' => $amount, 'date' => $date->toDateString(), 'created_by' => self::BY, 'created_at' => $date->toDateString() . ' 15:00:00', 'updated_at' => $date->toDateString() . ' 15:00:00'];
            }
        };
        $repairs = ['Repair of ceiling fans', 'Plumbing work in washrooms', 'Whitewash of two classrooms', 'Generator service and oil change', 'Repair of student desks', 'Electric wiring in computer lab', 'Water motor repair', 'CCTV camera replacement'];
        $others = ['Stationery for office', 'Printing of exam papers', 'Refreshments for parent-teacher meeting', 'Sports day prizes', 'Cleaning supplies', 'Annual function decoration', 'First aid supplies', 'Independence Day flags and decoration', 'Newspaper and courier charges'];
        for ($month = CarbonImmutable::parse('2025-04-01'); $month <= $this->today; $month = $month->addMonth()) {
            $rate = $month->year === 2025 || $month->month < 4 && $month->year === 2026 ? 0.9 : 1.0;
            $pay = $month->endOfMonth()->startOfDay()->subDays(1);
            $name = $month->format('F Y');
            $add('Salary', "Teachers' salaries for {$name}", (int) round($teachers * $rate, -2), $pay);
            $add('Salary', "Support staff salaries for {$name}", (int) round($support * $rate, -2), $pay);
            $hot = in_array($month->month, [4, 5, 8, 9, 10], true);
            $add('Bills', "K-Electric bill, {$name}", mt_rand($hot ? 520 : 260, $hot ? 780 : 420) * 100, $month->addDays(mt_rand(11, 17)));
            $add('Bills', "Sui gas bill, {$name}", mt_rand(25, 60) * 100, $month->addDays(mt_rand(11, 17)));
            $add('Bills', "Internet and telephone, {$name}", mt_rand(70, 90) * 100, $month->addDays(7));
            $add('Bills', "Water tankers, {$name}", mt_rand(8, 18) * 1000, $month->addDays(mt_rand(4, 22)));
            for ($i = mt_rand(1, 3); $i > 0; $i--) {
                $add('Maintenance', $this->pick($repairs), mt_rand(25, 280) * 100, $month->addDays(mt_rand(1, 26)));
            }
            for ($i = mt_rand(2, 4); $i > 0; $i--) {
                $add('Others', $this->pick($others), mt_rand(15, 190) * 100, $month->addDays(mt_rand(1, 26)));
            }
        }
        DB::table('expenses')->insert($rows);

        $this->stock();
        $this->library();

        $bills = [];
        for ($month = CarbonImmutable::parse('2025-04-01'); $month <= $this->today; $month = $month->addMonth()) {
            $paid = $month->diffInMonths($this->today) >= 1;
            $bills[] = ['billing_month' => $month->toDateString(), 'amount' => $month->toDateString() < '2026-04-01' ? 5000 : 6000, 'status' => $paid ? 'paid' : 'unpaid', 'date_of_payment' => $paid ? $month->addDays(mt_rand(4, 20))->toDateString() : null, 'created_at' => $month->toDateString() . ' 01:00:00', 'updated_at' => $month->toDateString() . ' 01:00:00'];
        }
        DB::table('system_invoices')->insert($bills);
    }

    private function stock(): void
    {
        $stamp = ['created_by' => self::BY, 'created_at' => '2025-04-05 10:00:00', 'updated_at' => '2025-04-05 10:00:00'];
        $vendors = [['Star Book Depot', 'Urdu Bazar'], ['Al-Madina Stationers', 'Saddar'], ['City Uniform House', 'Tariq Road'], ['Karachi Furniture Works', 'Liaquatabad'], ['Techno Computers', 'Saddar'], ['Clean & Bright Supplies', 'Nazimabad'], ['Champion Sports', 'Saddar'], ['Pak Science Traders', 'M.A. Jinnah Road'], ['Print Point Press', 'Pakistan Chowk'], ['Royal Electric Store', 'Gulshan-e-Iqbal']];
        $existing = DB::table('vendors')->orderBy('id')->pluck('id')->all();
        $vendorIds = [];
        foreach ($vendors as $i => [$name, $area]) {
            $data = ['v_name' => $name, 'c_name' => $this->pick(self::MEN) . ' ' . $this->pick(self::SURNAMES), 'email' => strtolower(preg_replace('/[^a-z]/i', '', $name)) . '@example.com', 'phone' => $this->phone(), 'address' => 'Shop ' . mt_rand(2, 90) . ", {$area}, Karachi"];
            if (isset($existing[$i])) {
                DB::table('vendors')->where('id', $existing[$i])->update($data);
                $vendorIds[] = $existing[$i];
            } else {
                $vendorIds[] = DB::table('vendors')->insertGetId($data + $stamp);
            }
        }

        $items = [ // name, category, place, reorder level, rate, vendor
            ['Whiteboard Marker (Black)', 'Stationery', 'Office store', 30, 90, 1], ['Whiteboard Marker (Blue)', 'Stationery', 'Office store', 30, 90, 1], ['Permanent Marker', 'Stationery', 'Office store', 11, 30, 1],
            ['A4 Paper Ream (80 gsm)', 'Stationery', 'Office store', 15, 1450, 1], ['Attendance Register', 'Stationery', 'Office store', 10, 220, 0], ['Answer Sheet Pack (100)', 'Stationery', 'Exam store', 20, 650, 8], ['Chalk Box', 'Stationery', 'Office store', 10, 120, 1], ['Stapler', 'Stationery', 'Office store', 3, 480, 1],
            ['School Tie', 'Uniform', 'Uniform room', 25, 350, 2], ['School Badge', 'Uniform', 'Uniform room', 50, 80, 2], ['Sports Shirt', 'Uniform', 'Uniform room', 20, 750, 2],
            ['Student Desk', 'Furniture', 'Ground floor', 5, 8500, 3], ['Teacher Chair', 'Furniture', 'Ground floor', 3, 6200, 3], ['Whiteboard 4x6 ft', 'Furniture', 'Ground floor', 2, 7800, 3],
            ['Computer Mouse', 'Computer Lab', 'Computer lab', 5, 650, 4], ['Keyboard', 'Computer Lab', 'Computer lab', 5, 1200, 4], ['Printer Toner', 'Computer Lab', 'Office', 3, 3800, 4], ['UPS Battery', 'Computer Lab', 'Computer lab', 1, 21500, 9],
            ['Floor Cleaner (5 L)', 'Cleaning', 'Cleaning store', 6, 950, 5], ['Hand Wash (5 L)', 'Cleaning', 'Cleaning store', 6, 1100, 5], ['Broom', 'Cleaning', 'Cleaning store', 5, 280, 5],
            ['Cricket Bat', 'Sports', 'Sports room', 3, 3200, 6], ['Football', 'Sports', 'Sports room', 4, 2400, 6], ['Badminton Racket', 'Sports', 'Sports room', 4, 1500, 6],
            ['Test Tube Set', 'Science Lab', 'Science lab', 5, 850, 7], ['Microscope Slides (Box)', 'Science Lab', 'Science lab', 4, 600, 7], ['LED Tube Light', 'Electrical', 'Office store', 8, 750, 9], ['First Aid Box', 'Medical', 'Reception', 2, 2600, 5],
        ];
        $old = DB::table('items')->orderBy('id')->pluck('id')->all();
        $itemIds = [];
        foreach ($items as $i => [$name, $category, $place, $level]) {
            // A few are at or below their reorder level.
            $data = ['name' => $name, 'category' => $category, 'location' => $place, 'qty_level' => $level, 'qty' => $i % 7 === 5 ? (int) floor($level * 0.6) : $level * mt_rand(2, 5)];
            if (isset($old[$i])) {
                DB::table('items')->where('id', $old[$i])->update($data);
                $itemIds[] = $old[$i];
            } else {
                $itemIds[] = DB::table('items')->insertGetId($data + $stamp);
            }
        }

        // The three old vouchers get today's prices; the rest are new.
        $rateOf = array_combine($itemIds, array_column($items, 4));
        foreach (DB::table('vouchers')->orderBy('id')->get() as $i => $voucher) {
            $net = 0;
            foreach (DB::table('voucher_details')->where('voucher_id', $voucher->id)->get() as $line) {
                DB::table('voucher_details')->where('id', $line->id)->update(['rate' => $rateOf[$line->item_id]]);
                $net += $line->qty * $rateOf[$line->item_id];
            }
            DB::table('vouchers')->where('id', $voucher->id)->update(['voucher_no' => 'PV-' . (1001 + $i), 'net_amount' => $net, 'vendor_id' => $vendorIds[1]]);
        }
        $number = 1004;
        for ($month = CarbonImmutable::parse('2025-08-01'); $month <= $this->today; $month = $month->addMonth()) {
            foreach ([mt_rand(2, 12), mt_rand(14, 26)] as $offset) {
                $date = $month->addDays($offset);
                if ($date > $this->today) {
                    continue;
                }
                $vendor = $this->pick(array_values(array_unique(array_column($items, 5))));
                $lines = array_slice($this->shuffled(array_keys(array_filter($items, fn ($item) => $item[5] === $vendor))), 0, mt_rand(1, 4));
                $voucher = DB::table('vouchers')->insertGetId(['vendor_id' => $vendorIds[$vendor], 'voucher_no' => 'PV-' . $number++, 'net_amount' => 0, 'voucher_date' => $date->toDateString(), 'created_by' => self::BY, 'created_at' => $date, 'updated_at' => $date]);
                $net = 0;
                foreach ($lines as $i) {
                    $rate = $items[$i][4];
                    $qty = $rate > 5000 ? mt_rand(1, 4) : ($rate > 1000 ? mt_rand(2, 10) : mt_rand(10, 40));
                    $net += $qty * $rate;
                    DB::table('voucher_details')->insert(['voucher_id' => $voucher, 'item_id' => $itemIds[$i], 'qty' => $qty, 'rate' => $rate, 'created_at' => $date, 'updated_at' => $date]);
                }
                DB::table('vouchers')->where('id', $voucher)->update(['net_amount' => $net]);
            }
        }
    }

    private function library(): void
    {
        $books = [
            ['Oxford Advanced Learner\'s Dictionary', 'A. S. Hornby', '10th', 'Oxford University Press', 3200], ['Alice in Wonderland', 'Lewis Carroll', 'Classic', 'Puffin', 650], ['Treasure Island', 'R. L. Stevenson', 'Abridged', 'Oxford University Press', 550],
            ['Oliver Twist', 'Charles Dickens', 'Abridged', 'Oxford University Press', 550], ['The Secret Garden', 'Frances H. Burnett', 'Classic', 'Puffin', 700], ['Black Beauty', 'Anna Sewell', 'Classic', 'Puffin', 650], ['Gulliver\'s Travels', 'Jonathan Swift', 'Abridged', 'Oxford University Press', 550],
            ['Around the World in Eighty Days', 'Jules Verne', 'Abridged', 'Oxford University Press', 550], ['The Jungle Book', 'Rudyard Kipling', 'Classic', 'Puffin', 700], ['Robinson Crusoe', 'Daniel Defoe', 'Abridged', 'Oxford University Press', 550], ['Heidi', 'Johanna Spyri', 'Classic', 'Puffin', 650],
            ['Little Women', 'Louisa May Alcott', 'Classic', 'Puffin', 750], ['The Railway Children', 'E. Nesbit', 'Classic', 'Puffin', 650], ['Sherlock Holmes: Short Stories', 'Arthur Conan Doyle', 'Abridged', 'Oxford University Press', 600], ['Charlie and the Chocolate Factory', 'Roald Dahl', '2016', 'Puffin', 950],
            ['Matilda', 'Roald Dahl', '2016', 'Puffin', 950], ['Bang-e-Dara', 'Allama Muhammad Iqbal', 'Reprint', 'Iqbal Academy', 600], ['Bal-e-Jibril', 'Allama Muhammad Iqbal', 'Reprint', 'Iqbal Academy', 550], ['Diwan-e-Ghalib', 'Mirza Ghalib', 'Reprint', 'Ferozsons', 700],
            ['Mirat-ul-Uroos', 'Deputy Nazir Ahmad', 'Reprint', 'Ferozsons', 500], ['Umrao Jan Ada', 'Mirza Hadi Ruswa', 'Reprint', 'Sang-e-Meel', 650], ['Umro Ayyar ki Kahaniyan', 'Various', '2nd', 'Ferozsons', 350], ['Ferozsons Urdu English Dictionary', 'Ferozsons', 'Revised', 'Ferozsons', 1400],
            ['Oxford School Atlas for Pakistan', 'Oxford', '4th', 'Oxford University Press', 1250], ['New Countdown 5', 'Oxford', '3rd', 'Oxford University Press', 820], ['The Science Factor 6', 'Oxford', '2nd', 'Oxford University Press', 860], ['Computer Whiz 7', 'Oxford', '3rd', 'Oxford University Press', 780],
            ['Physics for Class IX', 'Sindh Textbook Board', '2024', 'Sindh Textbook Board', 260], ['Chemistry for Class IX', 'Sindh Textbook Board', '2024', 'Sindh Textbook Board', 250], ['Biology for Class X', 'Sindh Textbook Board', '2024', 'Sindh Textbook Board', 270], ['Pakistan Studies for Class X', 'Sindh Textbook Board', '2023', 'Sindh Textbook Board', 180],
            ['Children\'s Illustrated Encyclopedia', 'DK', '8th', 'Dorling Kindersley', 4500], ['100 Facts: Space', 'Sue Becklake', '2nd', 'Miles Kelly', 900], ['100 Facts: Human Body', 'Steve Parker', '2nd', 'Miles Kelly', 900], ['A Brief History of Time', 'Stephen Hawking', 'Reprint', 'Bantam', 1300],
            ['Stories of the Prophets', 'Ibn Kathir', 'English', 'Darussalam', 1200], ['The Sealed Nectar', 'Safiur Rahman Mubarakpuri', 'Revised', 'Darussalam', 1500], ['Jinnah of Pakistan', 'Stanley Wolpert', 'Reprint', 'Oxford University Press', 1600], ['Peter Norton\'s Introduction to Computers', 'Peter Norton', '7th', 'McGraw-Hill', 1100], ['Grammar Skills 4', 'Learners', 'New', 'Learners Publishing', 540],
        ];
        $old = DB::table('books')->orderBy('id')->pluck('id')->all();
        foreach ($books as $i => [$title, $author, $edition, $publisher, $rate]) {
            $data = ['title' => $title, 'author' => $author, 'edition' => $edition, 'publisher' => $publisher, 'rate' => $rate, 'qty' => mt_rand(1, 12), 'description' => 'Shelf ' . chr(65 + $i % 6) . '-' . mt_rand(1, 9)];
            isset($old[$i])
                ? DB::table('books')->where('id', $old[$i])->update($data)
                : DB::table('books')->insert($data + ['created_by' => self::BY, 'created_at' => '2025-04-10 10:00:00', 'updated_at' => '2025-04-10 10:00:00']);
        }
    }

    // ---- 9. Enquiries, interviews, certificates, messages ---------------------------------------

    private function paperwork(): void
    {
        $remarks = ['Will visit again after Eid', 'Admission form given', 'Asked about sibling discount', 'Test scheduled for Saturday', 'Wants van service from North Karachi', 'Comparing fees with another school', 'Father will call back'];
        $enquiry = function (string $year, int $class, string $date, array $data) use ($remarks) {
            return $data + ['session_id' => $year === '25' ? self::SESSION_25 : $this->session26, 'class_id' => $class, 'religion' => 'Islam', 'place_of_birth' => 'Karachi', 'date_of_visiting' => $date, 'last_school' => $this->grade($class) <= -1 ? 'None (first school)' : $this->pick(self::SCHOOLS), 'seeking_class' => $this->className($class), 'remarks' => $this->pick($remarks), 'created_by' => self::BY];
        };
        foreach (['25', '26'] as $year) {
            // Eight became students…
            foreach (array_slice($this->shuffled(array_keys(array_filter($this->students, fn ($s) => $s['new'] === $year))), 0, 8) as $id) {
                $student = DB::table('students')->find($id);
                $date = CarbonImmutable::parse($student->date_of_admission)->subDays(mt_rand(1, 2))->toDateString();
                DB::table('visitor_students')->insert($enquiry($year, $this->students[$id]['class' . $year], $date, [
                    'name' => $student->name, 'father_name' => $student->father_name, 'student_id' => $id, 'email' => $student->email, 'gender' => $student->gender, 'phone' => $student->phone, 'address' => $student->address, 'date_of_birth' => $student->date_of_birth, 'remarks' => 'Admitted', 'created_at' => "{$date} 11:00:00", 'updated_at' => "{$student->date_of_admission} 11:00:00",
                ]));
            }
            // …the others are still only enquiries.
            for ($i = 0; $i < 17; $i++) {
                $date = $this->pick($this->schoolDays("20{$year}-04-01", $year === '25' ? '2026-03-31' : '2027-03-31'));
                $data = $enquiry($year, $class = $year === '25' && $i === 0 ? 34 : $this->pick(self::ORDER), $date, $this->visitor($class, 2000 + (int) $year) + ['created_at' => "{$date} 11:00:00", 'updated_at' => "{$date} 11:00:00"]);
                if ($year === '25' && $i === 0 && ($old = DB::table('visitor_students')->where('id', 1)->first())) {
                    DB::table('visitor_students')->where('id', 1)->update(array_diff_key($data, array_flip(['class_id', 'date_of_visiting', 'created_at', 'created_by', 'seeking_class'])) + ['seeking_class' => $this->className((int) $old->class_id)]);
                    continue;
                }
                DB::table('visitor_students')->insert($data);
            }
        }

        $questions = config('parentInterviewQuestions');
        $answers = [['Yes', 'Yes, very happy'], ['1st', '2nd', '3rd'], ['No', 'Mild asthma', 'Allergy to dust'], ['No']];
        $montessori = [['Yes'], ['Yes', 'With a little help'], ['Mixes easily', 'Plays alone at first'], ['9 pm', '9:30 pm', '10 pm'], ['Yes', 'Takes some time'], ['Yes', 'Sometimes'], ['Yes, a lot', 'Yes'], ['Drawing', 'Building blocks', 'Singing nasheeds'], ['Teddy bear', 'Toy cars', 'No'], ['No', 'Yes, play group for one year']];
        foreach (array_filter($this->students, fn ($s) => $s['new']) as $id => $student) {
            $fill = fn (array $list, array $options) => json_encode(array_map(fn ($row, $choices) => ['q' => $row['q'], 'a' => $this->pick($choices)], $list, array_slice($options, 0, count($list))));
            $guardian = DB::table('guardians')->find($student['guardian']);
            DB::table('parent_interviews')->insert([
                'student_id' => $id, 'father_qualification' => $this->pick(['Matric', 'Inter', 'Graduate', 'Graduate', 'Master']), 'mother_qualification' => $this->pick(['Matric', 'Inter', 'Graduate', 'Master']),
                'father_occupation' => $this->pick(self::JOBS), 'mother_occupation' => $this->pick(['Housewife', 'Housewife', 'School Teacher', 'Doctor']), 'other_job_father' => '-', 'other_job_mother' => '-', 'monthly_income' => (int) $guardian->income,
                'family_structure' => $this->pick(['Single', 'Join']), 'parents_living' => 'Living Together', 'no_of_children' => json_encode(['boys' => mt_rand(0, 3) + ($student['gender'] === 'Male' ? 1 : 0), 'girls' => mt_rand(0, 2) + ($student['gender'] === 'Female' ? 1 : 0)]),
                'questions' => $fill($questions['questions'], $answers), 'questions_montessori' => $fill($questions['questions_montessori_' . strtolower($student['gender'])], $montessori),
                'remarks' => $this->pick(['Parents are cooperative.', 'Child is confident and polite.', 'Shy at first, answered well later.', 'Recommended for admission.']),
                'created_at' => $student['from'] . ' 10:30:00', 'updated_at' => $student['from'] . ' 10:30:00',
            ]);
        }

        // Certificates: leavers get a transfer certificate, Grade X a character certificate. The old three held real names.
        $templates = app(CertificateTemplates::class);
        $html = function (int $id, string $key) use ($templates) {
            return collect($templates->for(Student::query()->with('StdClass')->findOrFail($id)))->firstWhere('key', $key);
        };
        foreach (DB::table('certificates')->get(['id', 'student_id', 'title']) as $old) {
            $made = $html((int) $old->student_id, str_contains(strtolower($old->title), 'transfer') ? 'transfer_certificate' : 'character_certificate');
            DB::table('certificates')->where('id', $old->id)->update(['title' => $made['title'], 'certificate' => $made['html'], 'updated_by' => self::BY]);
        }
        foreach (array_filter($this->students, fn ($s) => $s['to']) as $id => $student) {
            $made = $html($id, $student['class25'] === 39 && ! $student['class26'] ? 'character_certificate' : 'transfer_certificate');
            DB::table('certificates')->insert(['student_id' => $id, 'title' => $made['title'], 'certificate' => $made['html'], 'created_by' => self::BY, 'created_at' => $student['to'] . ' 12:00:00', 'updated_at' => $student['to'] . ' 12:00:00']);
        }
    }

    private function visitor(int $class, int $year): array
    {
        $female = $this->chance(48);
        $surname = $this->pick(self::SURNAMES);
        $name = $this->unique(fn () => $this->pick($female ? self::GIRLS : self::BOYS) . ' ' . $surname, 60) ?? $this->unique(fn () => ($female ? 'Syeda ' : 'Muhammad ') . $this->pick($female ? self::GIRLS : self::BOYS) . ' ' . $surname);

        return [
            'name' => $name, 'father_name' => $this->pick(self::MEN) . ' ' . $surname, 'student_id' => null, 'gender' => $female ? 'Female' : 'Male', 'email' => $this->email($name), 'phone' => $this->phone(), 'address' => $this->address(),
            'date_of_birth' => CarbonImmutable::create($year, 4, 1)->subYears($this->grade($class) + 5)->subDays(mt_rand(5, 330))->toDateString(),
        ];
    }

    private function messages(): void
    {
        foreach ([
            ['Winter uniform', 'Students should wear the full winter uniform from Monday. Sweaters are available at City Uniform House.', 6], ['Parent-teacher meeting', 'Report cards of the First Term Examination will be given on Saturday, 9:00 am to 12:30 pm. Both parents are requested to come.', 11],
            ['Fee reminder', 'Fees for December are due. A late fee of Rs 200 applies after the 10th of each month.', 13], ['Science exhibition', 'Grades VI to X will show their projects in the school hall. Parents are welcome from 10:00 am.', 24], ['Annual sports day', 'Practice starts next week. Names must be given to the class teacher by Friday.', 38],
        ] as $i => [$title, $text, $ahead]) {
            $made = $this->today->subDays(10 - $i)->toDateString() . ' 09:30:00';
            DB::table('notice_boards')->insert(['title' => $title, 'notice' => $text, 'till_date' => $this->today->addDays($ahead)->toDateString(), 'user_id' => self::BY, 'created_at' => $made, 'updated_at' => $made]);
        }
        foreach ([['Summer vacation', 'School will stay closed in June and July and reopen on the first working day of August.', '2026-07-31', '2026-05-22'], ['First Assessment schedule', 'The First Assessment starts on 7 September. The date sheet has been given to all students.', '2026-09-16', '2026-08-24'], ['Annual Examination 2026', 'The Annual Examination starts on 2 March. Fees must be cleared before the first paper.', '2026-03-13', '2026-02-16']] as [$title, $text, $till, $made]) {
            DB::table('notice_boards')->insert(['title' => $title, 'notice' => $text, 'till_date' => $till, 'user_id' => self::BY, 'created_at' => "{$made} 09:30:00", 'updated_at' => "{$made} 09:30:00"]);
        }

        $bell = [['New admission enquiry received', '/enquiries'], ['First Term Examination marks have been entered', '/results'], ['December invoices are past their due date', '/fees'], ['Answer sheet packs are below their reorder level', '/items'], ['A teacher is on leave today', '/attendance/leave'], ['Parent-teacher meeting notice published', '/notices']];
        foreach (DB::table('users')->where('active', 1)->pluck('id') as $user) {
            foreach ($bell as $i => [$text, $link]) {
                $made = $this->today->subDays(6 - $i)->toDateString() . ' 10:' . (10 + $i * 7) . ':00';
                DB::table('notifications')->insert(['notification' => $text, 'link' => $link, 'is_read' => $i < 3 ? 1 : 0, 'user_id' => $user, 'created_at' => $made, 'updated_at' => $made]);
            }
        }

        // Old logs: real names and numbers out.
        foreach (DB::table('notifications_log')->get(['id', 'email', 'phone']) as $log) {
            DB::table('notifications_log')->where('id', $log->id)->update(['phone' => $log->phone ? $this->phone() : null, 'email' => $log->email ? "parent{$log->id}@example.com" : null, 'message' => 'Your child was marked present today.']);
        }
        foreach (DB::table('sms_log')->get(['id', 'phone_info']) as $log) {
            $people = array_map(fn ($person) => ['no' => $this->phone(), 'name' => $this->pick(self::MEN) . ' ' . $this->pick(self::SURNAMES)] + (array) $person, json_decode($log->phone_info, true) ?: []);
            DB::table('sms_log')->where('id', $log->id)->update(['phone_info' => json_encode($people)]);
        }
        // Recent log rows only: nothing is sent.
        $now = array_keys(array_filter($this->students, fn ($s) => $s['class26'] && ! $s['to']));
        foreach (array_slice($this->shuffled($now), 0, 40) as $i => $id) {
            $student = DB::table('students')->find($id);
            $mail = $i % 4 === 3;
            $failed = $i % 13 === 7;
            $phone = $this->families[$this->students[$id]['guardian']]['phone'];
            $made = $this->pick($this->schoolDays('2026-10-01', '2026-12-31')) . ' 09:0' . ($i % 10) . ':00';
            DB::table('notifications_log')->insert([
                'type' => $mail ? 'mail' : 'sms', 'message' => $this->pick(["Dear parent, {$student->name} was marked present today.", "Dear parent, the fee invoice of {$student->name} for this month is ready.", "Dear parent, the result of {$student->name} can be collected on Saturday."]),
                'email' => $mail ? $student->email : null, 'phone' => $mail ? null : $phone, 'status_code' => $failed ? 400 : 200,
                'response' => json_encode($failed ? ['message' => 'Failed: the number is not in service'] : ['message' => ($mail ? 'Mail' : 'SMS') . ' sent successfully']), 'created_by' => self::BY, 'created_at' => $made, 'updated_at' => $made,
            ]);
        }
    }

    // ---- Helpers --------------------------------------------------------------------------------

    private function grade(int $class): int
    {
        return [1 => -2, 29 => -1, 30 => 0, 41 => 0, 31 => 1, 32 => 2, 33 => 3, 34 => 4, 35 => 5, 36 => 6, 37 => 7, 38 => 8, 40 => 9, 39 => 10][$class];
    }

    private function className(int $class): string
    {
        return (string) DB::table('classes')->where('id', $class)->value('name');
    }

    private function pick(array $list): mixed
    {
        return $list[array_rand($list)];
    }

    private function chance(int $percent): bool
    {
        return mt_rand(1, 100) <= $percent;
    }

    private function shuffled(array $list): array
    {
        $list = array_values($list);
        shuffle($list);

        return $list;
    }

    private function weighted(array $weights): string
    {
        $roll = mt_rand(1, array_sum($weights));
        foreach ($weights as $key => $weight) {
            if (($roll -= $weight) <= 0) {
                return (string) $key;
            }
        }

        return (string) array_key_last($weights);
    }

    private function normal(float $mean, float $spread): float
    {
        $u = mt_rand(1, 1000000) / 1000000;

        return $mean + $spread * sqrt(-2 * log($u)) * cos(2 * M_PI * mt_rand() / mt_getrandmax());
    }

    /** A day between two dates, or within $span days of the first. */
    private function between(string $from, string $to, ?int $span = null): string
    {
        $start = CarbonImmutable::parse($from);
        $days = $span ?? (int) $start->diffInDays(CarbonImmutable::parse($to));

        return $start->addDays(mt_rand(0, max($days, 0)))->toDateString();
    }

    private function weekday(string $date): string
    {
        $day = CarbonImmutable::parse($date);

        return ($day->isWeekend() ? $day->next(CarbonImmutable::MONDAY) : $day)->toDateString();
    }

    /** A name nobody has yet; null after $tries (when given). */
    private function unique(callable $make, ?int $tries = null): ?string
    {
        for ($i = 0; $i < ($tries ?? 400); $i++) {
            $name = $make();
            if (! isset($this->usedNames[$name])) {
                $this->usedNames[$name] = true;

                return $name;
            }
        }

        return $tries ? null : $name;
    }

    private function phone(): string
    {
        return '399' . ($this->phone += mt_rand(11, 997));
    }

    private function email(string $name): string
    {
        return strtolower(str_replace(' ', '.', $name)) . '@example.com';
    }

    private function cnic(bool $female): string
    {
        return '49999-' . ($this->cnic += mt_rand(1001, 99991)) . '-' . (mt_rand(0, 3) * 2 + ($female ? 2 : 1));
    }

    private function address(): string
    {
        return 'House ' . $this->pick(['A', 'B', 'C', 'R', 'L']) . '-' . mt_rand(1, 980) . ', Block ' . mt_rand(1, 16) . ', ' . $this->pick(self::AREAS) . ', Karachi';
    }
}
