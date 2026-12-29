<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Fills what DemoSessionsSeeder left empty in the "aligarh" demo school. Safe to run again: each part
 * only adds what is missing. Subjects of quizzes and the monthly student reviews are filled once their
 * migrations have run. Nothing is sent to anyone.
 *
 * Run: php artisan tenants:seed --class=DemoSessionsTopUpSeeder --tenants=aligarh
 */
class DemoSessionsTopUpSeeder extends Seeder
{
    private const BY = 2;

    private const SESSION_25 = 6;

    private int $session26;

    private CarbonImmutable $today;

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSessionsTopUpSeeder never runs in production: it changes the records of a whole school.');
        }
        $this->session26 = (int) DB::table('academic_sessions')->where('start', '2026-04-01')->value('id');
        if (tenant('id') !== 'aligarh' || ! $this->session26) {
            throw new RuntimeException('Run DemoSessionsSeeder on the "aligarh" demo school first.');
        }
        mt_srand(20261229);
        $this->today = CarbonImmutable::today();

        DB::transaction(function () {
            $this->interviews();
            $this->monthsNotInvoiced();
            $this->sectionQuizzes();
            $this->smsHistory();
            DB::table('guardians')->whereNull('created_at')->update(['created_at' => '2018-04-02 09:00:00']);
            DB::table('guardians')->whereNull('updated_at')->update(['updated_at' => '2025-04-01 09:00:00']);
            if (Schema::hasColumn('quizzes', 'subject_id')) {
                $this->quizSubjects();
            }
            if (Schema::hasTable('student_reviews')) {
                $this->reviews();
            }
        });
    }

    private function interviews(): void
    {
        $questions = config('parentInterviewQuestions');
        $answers = [['Yes', 'Yes, very happy'], ['1st', '2nd', '3rd'], ['No', 'Mild asthma', 'Allergy to dust'], ['No']];
        $montessori = [['Yes'], ['Yes'], ['Mixes easily'], ['9 pm', '9:30 pm', '10 pm'], ['Yes', 'Takes some time'], ['Yes', 'Sometimes'], ['Yes, a lot', 'Yes'], ['Drawing', 'Cricket', 'Reading stories'], ['Toy cars', 'Teddy bear', 'No'], ['No', 'Yes, play group for one year']];
        $fill = fn (array $list, array $options) => json_encode(array_map(fn ($row, $choices) => ['q' => $row['q'], 'a' => $this->pick($choices)], $list, $options));
        $students = DB::table('students')->leftJoin('parent_interviews as p', 'p.student_id', '=', 'students.id')->join('guardians as g', 'g.id', '=', 'students.guardian_id')
            ->where('students.active', 1)->whereNull('p.id')->get(['students.id', 'students.gender', 'students.date_of_admission', 'g.income', 'g.profession', 'students.guardian_relation']);
        foreach ($students as $student) {
            DB::table('parent_interviews')->insert([
                'student_id' => $student->id, 'father_qualification' => $this->pick(['Matric', 'Inter', 'Graduate', 'Master']), 'mother_qualification' => $this->pick(['Matric', 'Inter', 'Graduate']),
                'father_occupation' => $student->guardian_relation === 'Father' ? $student->profession : 'Shopkeeper', 'mother_occupation' => $student->guardian_relation === 'Mother' ? $student->profession : 'Housewife',
                'other_job_father' => '-', 'other_job_mother' => '-', 'monthly_income' => (int) $student->income, 'family_structure' => $this->pick(['Single', 'Join']), 'parents_living' => 'Living Together',
                'no_of_children' => json_encode(['boys' => mt_rand(0, 2) + ($student->gender === 'Male' ? 1 : 0), 'girls' => mt_rand(0, 2) + ($student->gender === 'Female' ? 1 : 0)]),
                'questions' => $fill($questions['questions'], $answers), 'questions_montessori' => $fill($questions['questions_montessori_' . strtolower($student->gender)], $montessori),
                'remarks' => $this->pick(['Parents are cooperative.', 'Confident and polite child.', 'Recommended for admission.']),
                'created_at' => $student->date_of_admission . ' 10:30:00', 'updated_at' => $student->date_of_admission . ' 10:30:00',
            ]);
        }
        $this->say('Parent interviews added', count($students));
    }

    /**
     * The unpaid fee report lists months that have no invoice yet, and the "new invoice" page needs students
     * who can get one. So a few seeded invoices are taken out: two a class for December 2026, and one a class
     * for March 2026 (only where nothing was owed before or after, so later arrears stay right).
     */
    private function monthsNotInvoiced(): void
    {
        foreach (['2026-12-01' => [$this->session26, 2], '2026-03-01' => [self::SESSION_25, 1]] as $month => [$session, $each]) {
            $removed = [];
            foreach (DB::table('academic_session_history')->where('academic_session_id', $session)->distinct()->pluck('class_id') as $class) {
                $students = DB::table('students as s')->join('academic_session_history as h', fn ($join) => $join->on('h.student_id', '=', 's.id')->where('h.academic_session_id', $session))
                    ->where('h.class_id', $class)->where('s.active', 1)->where('s.date_of_enrolled', '<=', substr($month, 0, 4) - ($month === '2026-03-01' ? 1 : 0) . '-04-30')->pluck('s.id');
                $missing = $students->diff(DB::table('invoice_months')->where('month', $month)->whereIn('student_id', $students)->pluck('student_id'))->count();
                if ($missing >= $each) {
                    continue; // done before
                }
                $invoices = DB::table('invoice_master as m')->join('invoice_details as d', fn ($join) => $join->on('d.invoice_id', '=', 'm.id')->where('d.fee_name', 'Arrears'))
                    ->whereIn('m.student_id', $students)->where('m.payment_month', $month)->where('m.created_by', self::BY)
                    ->whereTime('m.updated_at', '11:00:00') // as seeded, not touched in the app since
                    ->where('d.amount', 0)->where('m.date_of_payment', '<>', $this->today->toDateString())
                    ->when($month === '2026-03-01', fn ($query) => $query->whereColumn('m.paid_amount', 'm.net_amount')->whereColumn('m.date_of_payment', '<=', 'm.due_date'))
                    ->orderBy('m.id')->limit($each - $missing)->pluck('m.id');
                $removed = [...$removed, ...$invoices];
            }
            DB::table('invoice_details')->whereIn('invoice_id', $removed)->delete();
            DB::table('invoice_months')->whereIn('invoice_id', $removed)->delete();
            DB::table('invoice_master')->whereIn('id', $removed)->delete();
            $this->say("Months left without an invoice, {$month}", count($removed));
        }
    }

    /** Quizzes for one section of the classes that have several. */
    private function sectionQuizzes(): void
    {
        $added = 0;
        foreach ([[41, 'Physics', 21, '2026-10-20'], [42, 'Chemistry', 33, '2026-11-17'], [1, 'English', 2, '2026-10-14'], [38, 'Urdu', 22, '2026-11-24'], [40, 'Mathematics', 23, '2026-12-16']] as [$section, $subject, $teacher, $date]) {
            if (DB::table('quizzes')->where(['section_id' => $section, 'date' => $date])->exists()) {
                continue;
            }
            $class = (int) DB::table('sections')->where('id', $section)->value('class_id');
            $id = (string) Str::uuid();
            $stamp = ['created_at' => "{$date} 13:00:00", 'updated_at' => "{$date} 13:00:00"];
            DB::table('quizzes')->insert(['id' => $id, 'title' => "{$subject}: Section test", 'class_id' => $class, 'section_id' => $section, 'academic_session_id' => $this->session26, 'date' => $date, 'teacher_id' => $teacher, 'total_marks' => '20'] + $stamp);
            foreach (DB::table('students')->where(['section_id' => $section, 'active' => 1])->where('date_of_enrolled', '<=', $date)->pluck('id') as $student) {
                $present = mt_rand(1, 100) > 6;
                DB::table('quiz_result')->insert(['id' => (string) Str::uuid(), 'quiz_id' => $id, 'student_id' => $student, 'obtain_marks' => $present ? (string) mt_rand(8, 20) : '0', 'present' => (int) $present] + $stamp);
            }
            $added++;
        }
        $this->say('Section quizzes added', $added);
    }

    /** Rows of the classic SMS history for this year: records only, nothing is sent. */
    private function smsHistory(): void
    {
        if (DB::table('sms_log')->where('created_at', '>=', '2025-04-01')->where('created_by', self::BY)->exists()) {
            return;
        }
        $texts = [
            '2025-08-04' => 'Dear parents, school reopens today after the summer vacation. Timings are 8:00 am to 12:30 pm.', '2025-10-03' => 'Dear parents, the First Assessment starts on 6 October. Please make sure your child revises daily.',
            '2026-02-20' => 'Dear parents, the Annual Examination starts on 2 March. Kindly clear all fees before the first paper.', '2026-04-02' => 'Dear parents, the new session 2026-2027 has started. Book lists are available at the office.',
            '2026-09-04' => 'Dear parents, the First Assessment starts on 7 September. The date sheet has been given to students.', '2026-11-27' => 'Dear parents, the First Term Examination starts on 1 December. Students must reach school by 7:45 am.',
            '2026-12-22' => 'Dear parents, report cards will be given at the parent-teacher meeting on Saturday, 9:00 am to 12:30 pm.',
        ];
        $left = 5200;
        foreach ($texts as $date => $text) {
            $people = DB::table('guardians')->inRandomOrder(crc32($date))->limit(40)->get(['id', 'name', 'phone'])->map(fn ($g) => ['send_to' => 'guardian', 'id' => $g->id, 'no' => $g->phone, 'name' => $g->name])->all();
            $left -= count($people);
            DB::table('sms_log')->insert(['phone_info' => json_encode($people), 'message' => $text, 'api_response' => json_encode(['type' => 'text', 'totalprice' => (string) count($people), 'totalgsm' => '1', 'remaincredit' => (string) $left]), 'total_price' => count($people), 'created_by' => self::BY, 'created_at' => "{$date} 11:00:00"]);
        }
        $this->say('SMS history rows added', count($texts));
    }

    /** Seeded quizzes are titled "Subject: …". */
    private function quizSubjects(): void
    {
        $done = 0;
        foreach (DB::table('quizzes')->whereNull('subject_id')->where('title', 'like', '%: %')->get(['id', 'title', 'class_id']) as $quiz) {
            $subject = DB::table('subjects')->where('class_id', $quiz->class_id)->where('name', Str::beforeLast($quiz->title, ': '))->value('id');
            if ($subject) {
                $done += DB::table('quizzes')->where('id', $quiz->id)->update(['subject_id' => $subject]);
            }
        }
        $this->say('Quizzes given their subject', $done);
    }

    /** Monthly ratings (1-5) that follow each student's exam marks and attendance. */
    private function reviews(): void
    {
        $comments = [
            2 => ['Homework is often missing.', 'Needs to pay attention in class.', 'Please meet the class teacher.'],
            3 => ['Satisfactory, can do better with revision.', 'Should take part more in class.'],
            4 => ['Good month, well done.', 'Works neatly and on time.'],
            5 => ['Excellent in every way.', 'A model student this month.'],
        ];
        $added = 0;
        foreach ([[self::SESSION_25, '2025-04-01', '2026-03-31'], [$this->session26, '2026-04-01', '2027-03-31']] as [$session, $start, $end]) {
            $percent = DB::table('student_results as r')->join('subject_result_attributes as a', 'a.id', '=', 'r.subject_result_attribute_id')->join('exams as e', 'e.id', '=', 'r.exam_id')
                ->where('e.academic_session_id', $session)->groupBy('r.student_id')->selectRaw('r.student_id, 100 * SUM(r.total_obtain_marks) / SUM(a.total_marks) p')->pluck('p', 'student_id');
            $present = DB::table('student_attendances')->whereBetween('date', [$start, $end])->groupBy('student_id')->selectRaw('student_id, AVG(status) p')->pluck('p', 'student_id');
            $firstSection = DB::table('sections')->orderByDesc('id')->pluck('id', 'class_id');
            $students = DB::table('students as s')->join('academic_session_history as h', 'h.student_id', '=', 's.id')->where('h.academic_session_id', $session)
                ->get(['s.id', 's.class_id as now', 's.section_id', 'h.class_id', 's.date_of_enrolled', 's.date_of_leaving', 's.active']);
            for ($month = CarbonImmutable::parse($start); $month <= $this->today && $month->toDateString() <= $end; $month = $month->addMonth()) {
                if (in_array($month->month, [6, 7], true)) {
                    continue; // summer vacation
                }
                $have = DB::table('student_reviews')->where('month', $month->toDateString())->pluck('student_id')->flip();
                $rows = [];
                foreach ($students as $student) {
                    if ($have->has($student->id) || $student->date_of_enrolled > $month->endOfMonth()->toDateString() || (! $student->active && $student->date_of_leaving < $month->toDateString())) {
                        continue;
                    }
                    $level = ($percent[$student->id] ?? 68) / 20;
                    $rate = fn (float $about) => max(1, min(5, (int) round($about + mt_rand(-7, 7) / 10)));
                    $points = [
                        'participation' => $rate($level), 'homework' => $rate($level + 0.1), 'behaviour' => $rate(max(3.4, $level + 0.4)), 'effort' => $rate($level + 0.2),
                        'punctuality' => $rate(5 - (1 - ($present[$student->id] ?? 0.93)) * 14),
                    ];
                    $made = min($month->endOfMonth()->subDays(2)->toDateString(), $this->today->toDateString()) . ' 12:00:00';
                    $rows[] = [
                        'student_id' => $student->id, 'academic_session_id' => $session, 'class_id' => $student->class_id, 'section_id' => $student->now === $student->class_id ? $student->section_id : $firstSection[$student->class_id], 'month' => $month->toDateString(),
                        'comment' => mt_rand(1, 100) <= 45 ? $this->pick($comments[max(2, (int) round(array_sum($points) / 5))]) : null, 'created_by' => self::BY, 'created_at' => $made, 'updated_at' => $made,
                    ] + $points;
                }
                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('student_reviews')->insert($chunk);
                }
                $added += count($rows);
            }
        }
        $this->say('Monthly student reviews added', $added);
    }

    private function pick(array $list): mixed
    {
        return $list[array_rand($list)];
    }

    private function say(string $what, int $count): void
    {
        $this->command?->line("  {$what}: {$count}");
    }
}
