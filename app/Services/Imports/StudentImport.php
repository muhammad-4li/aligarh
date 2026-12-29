<?php

namespace App\Services\Imports;

use App\Http\Requests\Spa\Guardians\StoreGuardianRequest;
use App\Http\Requests\Spa\Students\StudentDetailsRules;
use App\Model\AcademicSessionHistory;
use App\Model\AdditionalFee;
use App\Model\Classe;
use App\Model\Guardian;
use App\Model\Section;
use App\Model\Student;
use App\Model\User;
use App\Services\Fees\FeeScenario;
use App\Services\Students\StudentAdmission;
use App\Support\GridChanges;
use App\Support\Permissions;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Students with their guardians. The rules are those of the admission form (GR number, class and section,
 * fees, the school's student limit). Brothers and sisters are matched to one guardian by phone number: the
 * same phone and name is one guardian; the same phone with different names is asked about.
 */
class StudentImport extends Importer
{
    use StudentDetailsRules;

    private const AMOUNT = ['integer', 'min:0', 'max:10000000'];

    private ?array $columns = null;

    public function __construct(private FeeScenario $scenario, private StudentAdmission $admission, private Permissions $permissions) {}

    public function permission(): string
    {
        return 'students.add';
    }

    public function noun(): string
    {
        return 'students';
    }

    public function columns(): array
    {
        return $this->columns ??= [
            self::column('gr_number', 'GR number', true, hint: 'Letters and numbers only. The class and section letters are put in front by themselves.', example: '1201'),
            self::column('name', 'Student name', true, example: 'Ali Tariq'),
            self::column('father_name', 'Father name', true, example: 'Tariq Mehmood'),
            self::column('gender', 'Gender', true, 'choice', options: ['Male', 'Female'], example: 'Male'),
            self::column('date_of_birth', 'Date of birth', true, 'date', example: '25/03/2018'),
            self::column('class', 'Class', true, 'choice', options: Classe::query()->orderBy('id')->pluck('name')->unique()->values()->all(), example: 'Class 1'),
            self::column('section', 'Section', true, hint: 'A section of that class.', example: 'A'),
            self::column('date_of_admission', 'Admission date', true, 'date', example: '01/04/2025'),
            self::column('guardian_name', 'Guardian name', hint: 'Leave empty when it is the father.', example: 'Tariq Mehmood'),
            self::column('guardian_relation', 'Relation', hint: 'Needed when the guardian is not the father.', example: 'Uncle'),
            self::column('guardian_phone', 'Guardian phone', kind: 'phone', hint: 'Brothers and sisters are put under one guardian by this number.', example: '0300-1234567'),
            self::column('guardian_email', 'Guardian email', example: 'tariq@example.com'),
            self::column('profession', 'Guardian profession', example: 'Teacher'),
            self::column('address', 'Address', example: 'House 12, Block B'),
            self::column('phone', 'Student phone', kind: 'phone', example: '0321-7654321'),
            self::column('tuition_fee', 'Monthly tuition fee', kind: 'number', hint: "Empty: the school's default fee.", example: '3000'),
            self::column('discount', 'Monthly discount', kind: 'number', example: '500'),
            self::column('late_fee', 'Late fee', kind: 'number', hint: "Empty: the school's default late fee.", example: '200'),
            self::column('place_of_birth', 'Place of birth', example: 'Lahore'),
            self::column('religion', 'Religion', example: 'Islam'),
            self::column('last_school', 'Last school', example: 'City Public School'),
            self::column('receipt_no', 'Receipt number', example: '4521'),
        ];
    }

    public function check(array $rows, array $answers, User $by): ImportCheck
    {
        $check = new ImportCheck();
        $fees = $this->scenario->current();
        $extra = $this->extraFees($check, $fees, $answers);
        $extraTotal = array_sum(array_column($extra, 'amount'));
        $classes = Classe::query()->orderByDesc('id')->get()->keyBy(fn ($class) => mb_strtolower(trim((string) $class->name)));
        $sections = Section::query()->get()->groupBy('class_id');
        $rules = Arr::except($this->detailRules(), ['guardian_id', 'guardian_relation', 'date_of_enrolled', 'seeking_class', 'email']) + [
            'gr_number' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9]+$/'],
            'class' => ['required'],
            'section' => ['required'],
            'tuition_fee' => ['required', ...self::AMOUNT],
            'late_fee' => ['nullable', ...self::AMOUNT],
            'discount' => ['nullable', ...self::AMOUNT],
            'guardian_relation' => ['required', 'string', 'max:255'],
        ];
        foreach ((new StoreGuardianRequest())->rules() as $field => $rule) {
            if (isset(self::GUARDIAN[$field])) {
                $rules[self::GUARDIAN[$field]] = $rule;
            }
        }
        $messages = $this->detailMessages() + ['gr_number.regex' => 'Letters and numbers only.', 'guardian_relation.required' => 'Say how they are related, e.g. Uncle.'];

        $grNumbers = [];
        foreach ($rows as $row) {
            $id = $row['id'];
            $cells = $this->tidy($row['cells']);
            if ($cells['guardian_name'] === '') {
                $cells['guardian_name'] = $cells['father_name'];
            }
            if ($cells['guardian_relation'] === '' && $cells['guardian_name'] !== '' && self::nameKey($cells['guardian_name']) === self::nameKey($cells['father_name'])) {
                $cells['guardian_relation'] = 'Father';
            }
            $cells['tuition_fee'] = $cells['tuition_fee'] === '' ? (string) $fees['tuition_fee'] : $cells['tuition_fee'];
            $cells['late_fee'] = $cells['late_fee'] === '' ? (string) $fees['late_fee'] : $cells['late_fee'];
            $check->rows[] = ['id' => $id, 'cells' => $cells];
            $this->validate($check, $id, $cells, $rules, $messages);

            $class = $classes->get(mb_strtolower($cells['class']));
            $section = $class ? ($sections[$class->id] ?? collect())->first(fn ($item) => in_array(mb_strtolower($cells['section']), [mb_strtolower(trim((string) $item->name)), mb_strtolower(trim((string) $item->nick_name))], true)) : null;
            if ($cells['class'] !== '' && $class === null) {
                $check->problems[GridChanges::key($id, 'class')] = 'There is no such class.';
            } elseif ($class !== null && $cells['section'] !== '' && $section === null) {
                $check->problems[GridChanges::key($id, 'section')] = "{$class->name} has no such section.";
            }
            if ($section !== null) {
                $check->plan[$id] = ['class_id' => $class->id, 'section_id' => $section->id];
                $grNumbers[$id] = mb_strtolower(StudentAdmission::grNumber($class, $section, $cells['gr_number']));
            }
            if (ctype_digit($cells['discount']) && ctype_digit($cells['tuition_fee']) && (int) $cells['discount'] > (int) $cells['tuition_fee'] + $extraTotal) {
                $check->problems[GridChanges::key($id, 'discount')] = 'More than the total fee.';
            }
        }

        $this->checkGrNumbers($check, $grNumbers);
        $this->matchGuardians($check, $answers, $by);
        $this->noteDoubles($check);

        $left = StudentAdmission::placesLeft();
        if ($left !== null && $left < count($rows)) {
            $check->blocker = 'The school has room for ' . self::count($left, 'more student', 'more students') . ', and the file has ' . number_format(count($rows)) . '. Ask the school owner to raise the limit.';
        }
        $check->plan['extra_fees'] = $extra;

        return $check;
    }

    public function save(ImportCheck $check, User $by): array
    {
        $created = ['students' => [], 'guardians' => []];
        $new = [];
        foreach ($check->rows as $row) {
            $cells = array_map(fn (string $text) => $text === '' ? null : $text, $row['cells']);
            $plan = $check->plan[$row['id']];
            $guardianId = $plan['guardian_id'] ?? $new[$plan['new_guardian']] ?? null;
            if ($guardianId === null) {
                $guardian = new Guardian();
                $guardian->forceFill(array_map(fn (string $column) => $cells[$column], self::GUARDIAN) + ['created_by' => $by->id])->save();
                $guardianId = $new[$plan['new_guardian']] = $guardian->id;
                $created['guardians'][] = $guardian->id;
            }
            $created['students'][] = $this->admission->admit([
                'class_id' => $plan['class_id'],
                'section_id' => $plan['section_id'],
                'guardian_id' => $guardianId,
                'date_of_enrolled' => $cells['date_of_admission'],
                'additional_fees' => $check->plan['extra_fees'],
            ] + $cells, $by)->id;
        }

        return $created;
    }

    /** Undone only while nobody has used the students: no invoice, attendance, marks, login, change or promotion. */
    public function undo(array $created): ?string
    {
        $students = $created['students'] ?? [];
        $used = collect();
        $tables = DB::select("SELECT table_name AS name FROM information_schema.columns WHERE table_schema = DATABASE() AND column_name = 'student_id'");
        foreach ($tables as $table) {
            if (! in_array($table->name, ['academic_session_history', 'additional_fees'], true)) {
                $used = $used->concat(DB::table($table->name)->whereIn('student_id', $students)->distinct()->pluck('student_id'));
            }
        }
        $used = $used
            ->concat(Student::query()->whereKey($students)->where(fn ($query) => $query->whereNotNull('updated_by')->orWhere('active', '!=', 1))->pluck('id'))
            ->concat(User::query()->where('user_type', 'student')->whereIn('foreign_id', $students)->pluck('foreign_id'))
            ->concat(AcademicSessionHistory::query()->whereIn('student_id', $students)->groupBy('student_id')->havingRaw('COUNT(*) > 1')->pluck('student_id'))
            ->unique();
        if ($used->isNotEmpty()) {
            return self::count($used->count(), 'of these students is', 'of these students are') . ' already in use (a fee invoice, attendance, marks, a login or a change), so this import can no longer be undone.';
        }

        AdditionalFee::query()->whereIn('student_id', $students)->delete();
        AcademicSessionHistory::query()->whereIn('student_id', $students)->delete();
        Student::query()->whereKey($students)->delete();
        // A guardian who got another child, a login or a change since then stays.
        $guardians = Guardian::query()->whereKey($created['guardians'] ?? [])->whereNull('updated_by')->whereDoesntHave('Students')->pluck('id');
        $logins = User::query()->where('user_type', 'guardian')->whereIn('foreign_id', $guardians)->pluck('foreign_id');
        Guardian::query()->whereKey($guardians->diff($logins))->delete();

        return null;
    }

    /** A guardian's field => the column it comes from. */
    private const GUARDIAN = ['name' => 'guardian_name', 'phone' => 'guardian_phone', 'email' => 'guardian_email', 'profession' => 'profession', 'address' => 'address'];

    /** The school's other default fees, each asked about: a monthly one is on unless they say no, a one-time one off. */
    private function extraFees(ImportCheck $check, array $fees, array $answers): array
    {
        $chosen = [];
        foreach ($fees['additional_fees'] as $fee) {
            if ($fee['active'] && $check->ask(
                $answers,
                'fee:' . $fee['name'],
                "Charge these students \"{$fee['name']}\", Rs " . number_format($fee['amount']) . ($fee['one_time'] ? ' once?' : ' each month?'),
                ['yes' => 'Yes', 'no' => 'No'],
                $fee['one_time'] ? 'no' : 'yes',
            ) === 'yes') {
                $chosen[] = $fee;
            }
        }

        return $chosen;
    }

    /** @param array<int, string> $numbers row => whole GR number, in small letters */
    private function checkGrNumbers(ImportCheck $check, array $numbers): void
    {
        $taken = Student::query()->whereIn('gr_no', array_values($numbers))->pluck('name', 'gr_no')->mapWithKeys(fn ($name, $gr) => [mb_strtolower($gr) => $name]);
        $rowsOf = [];
        foreach ($numbers as $row => $number) {
            $rowsOf[$number][] = $row;
        }
        foreach ($numbers as $row => $number) {
            $problem = match (true) {
                $taken->has($number) => "Already used by {$taken[$number]}.",
                count($rowsOf[$number]) > 1 => 'Twice in the file: rows ' . implode(' and ', array_slice($rowsOf[$number], 0, 3)) . '.',
                default => null,
            };
            if ($problem !== null) {
                $check->problems[GridChanges::key($row, 'gr_number')] ??= $problem;
            }
        }
    }

    private function matchGuardians(ImportCheck $check, array $answers, User $by): void
    {
        $rows = collect($check->rows);
        $byPhone = $rows->groupBy(fn (array $row) => self::samePhone($row['cells']['guardian_phone']));
        $here = Guardian::query()->whereNotNull('phone')->where('phone', '!=', '')->orderBy('id')->get(['id', 'name', 'phone'])
            ->groupBy(fn ($guardian) => self::samePhone($guardian->phone));
        $assign = function (array $row, array $to) use ($check) {
            $check->plan[$row['id']] = ($check->plan[$row['id']] ?? []) + $to;
        };

        $joined = 0;
        foreach ($byPhone as $phone => $family) {
            $phone = (string) $phone;
            if ($phone === '') {
                // Without a number nobody can tell who belongs together: one guardian each.
                $family->each(fn (array $row) => $assign($row, ['new_guardian' => "row:{$row['id']}"]));
                continue;
            }
            $known = $here->get($phone, collect());
            $match = fn (array $row) => $known->first(fn ($guardian) => self::nameKey($guardian->name) === self::nameKey($row['cells']['guardian_name']));
            [$matched, $others] = $family->partition(fn (array $row) => $match($row) !== null);
            foreach ($matched as $row) {
                $assign($row, ['guardian_id' => $match($row)->id]);
                $joined++;
            }
            if ($others->isEmpty()) {
                continue;
            }
            $names = $others->groupBy(fn (array $row) => self::nameKey($row['cells']['guardian_name']));
            $answer = 'different';
            if ($known->isNotEmpty() || $names->count() > 1) {
                $people = $known->map(fn ($guardian) => "{$guardian->name} (already here)")
                    ->concat($names->map(fn (Collection $group) => $group->first()['cells']['guardian_name'] . ' (guardian of ' . $group->pluck('cells.name')->implode(', ') . ')'));
                $answer = $check->ask($answers, "guardian:{$phone}", $others->first()['cells']['guardian_phone'] . ' is the phone of ' . $people->join(', ', ' and ') . '. Are they one person?', ['same' => 'One person', 'different' => 'Different people']);
            }
            foreach ($others as $row) {
                if ($answer === 'same' && $known->isNotEmpty()) {
                    $assign($row, ['guardian_id' => $known->first()->id]);
                    $joined++;
                } else {
                    $assign($row, ['new_guardian' => $answer === 'same' ? $phone : $phone . ':' . self::nameKey($row['cells']['guardian_name'])]);
                }
            }
        }

        $new = collect($check->plan)->pluck('new_guardian')->filter()->countBy();
        $classes = collect($check->plan)->pluck('class_id')->filter()->unique()->count();
        $check->summary = array_values(array_filter([
            self::count($rows->count(), 'student', 'students') . ' in ' . self::count($classes, 'class', 'classes'),
            $new->isNotEmpty() ? self::count($new->count(), 'new guardian', 'new guardians') : null,
            $joined ? self::count($joined, 'student joins', 'students join') . ' a guardian already here' : null,
        ]));
        if (($shared = $new->filter(fn (int $children) => $children > 1))->isNotEmpty()) {
            $check->notes[] = self::count($shared->count(), 'new guardian has', 'new guardians have') . ' more than one child in this file.';
        }
        if (($without = $byPhone->get('', collect())->count()) > 0) {
            $check->notes[] = self::count($without, 'row has', 'rows have') . ' no guardian phone. Each of them gets their own guardian, also when they are brothers and sisters.';
        }
        if ($new->isNotEmpty() && ! $this->permissions->allows($by, 'guardian.add')) {
            $check->blocker = 'You may not add guardians, and this file has new ones. Ask for the "add guardian" permission.';
        }
    }

    /** Students who look admitted already: the same name, father and date of birth. */
    private function noteDoubles(ImportCheck $check): void
    {
        $key = fn (string $name, string $father, string $born) => self::nameKey($name) . '|' . self::nameKey($father) . '|' . $born;
        $here = Student::query()->whereIn('date_of_birth', collect($check->rows)->pluck('cells.date_of_birth')->filter(fn ($date) => preg_match('/^\d{4}-\d\d-\d\d$/', $date))->unique())
            ->get(['name', 'father_name', 'date_of_birth', 'gr_no'])->keyBy(fn ($student) => $key((string) $student->name, (string) $student->father_name, substr((string) $student->getRawOriginal('date_of_birth'), 0, 10)));
        $doubles = collect($check->rows)->filter(fn (array $row) => $here->has($key($row['cells']['name'], $row['cells']['father_name'], $row['cells']['date_of_birth'])));
        if ($doubles->isNotEmpty()) {
            $check->notes[] = 'Maybe admitted already (same name, father and date of birth): ' . $doubles->take(10)->map(fn (array $row) => "{$row['cells']['name']} (row {$row['id']})")->implode(', ') . ($doubles->count() > 10 ? ' and ' . ($doubles->count() - 10) . ' more' : '') . '.';
        }
    }

    private static function nameKey(?string $name): string
    {
        return mb_strtolower((string) preg_replace('/[^\p{L}\p{N}]+/u', '', (string) $name));
    }
}
