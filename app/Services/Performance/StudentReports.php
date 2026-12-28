<?php

namespace App\Services\Performance;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** The student reports, put together from StudentFigures. */
class StudentReports
{
    /** The longest list of students with low attendance; the report says how many there are in all. */
    private const LOW_ATTENDANCE = 100;

    private array $settings;

    private array $rules;

    private StudentRemarks $remarks;

    public function __construct(PerformanceSettings $settings, private StudentFigures $figures, private AttendanceCounts $attendance)
    {
        $this->settings = $settings->all();
        $this->rules = $settings->rules();
        $this->remarks = new StudentRemarks($this->settings);
    }

    /** One student, or null when they were not in a class in the session. */
    public function student(Period $period, int $studentId): ?array
    {
        $classId = DB::table('academic_session_history')->where('academic_session_id', $period->sessionId)
            ->where('student_id', $studentId)->orderByDesc('id')->value('class_id');
        $class = $classId ? $this->figures->classes($period, [$classId])[$classId] ?? null : null;
        $person = collect($class['students'] ?? [])->firstWhere('student.id', $studentId);

        return $person ? $this->header($period) + ['student' => $this->withRemarks($person)] : null;
    }

    /** Every student of a class, for printing one report after another. */
    public function classStudents(Period $period, int $classId, ?int $sectionId): array
    {
        $class = $this->figures->classes($period, [$classId])[$classId] ?? null;

        return $this->header($period) + ['students' => $this->listed($class, $sectionId)->map($this->withRemarks(...))->all()];
    }

    public function classOverview(Period $period, int $classId, ?int $sectionId): array
    {
        $class = $this->figures->classes($period, [$classId])[$classId] ?? null;
        $students = $this->listed($class, $sectionId);

        return $this->header($period) + [
            'students' => $students->map(fn ($person) => [
                ...$this->line($person),
                'parts' => $person['parts'],
                'subjects' => array_map(fn ($subject) => [
                    'id' => $subject['id'], 'score' => $subject['score'], 'status' => $subject['status'],
                ], $person['subjects']),
            ])->all(),
            // With a section chosen, its own averages; the class average stays beside them.
            'subjects' => collect($class['subjects'] ?? [])->map(function ($subject) use ($students) {
                $rows = $students->flatMap(fn ($person) => $person['subjects'])->where('id', $subject['id']);

                return [
                    'id' => $subject['id'], 'name' => $subject['name'], 'class_average' => $subject['average'],
                    'average' => $rows->whereNotNull('score')->isEmpty() ? null : round($rows->whereNotNull('score')->avg('score'), 1),
                    'strong' => $rows->where('status', 'strong')->count(), 'needs_work' => $rows->where('status', 'needs_work')->count(),
                ];
            })->values()->all(),
            'exams' => collect($class['exams'] ?? [])->map(fn ($exam) => [
                ...$exam, 'average' => $this->average($students->flatMap(fn ($person) => $person['exams'])->where('id', $exam['id'])->pluck('percent')),
            ])->values()->all(),
            'bands' => $this->bands($students),
            'average' => StudentFigures::mean($students->pluck('score')),
            'attendance' => AttendanceCounts::total($students->pluck('attendance')->filter())['percent'],
        ];
    }

    /** One subject in a class, exam by exam and student by student. */
    public function subject(Period $period, int $classId, int $subjectId, ?int $sectionId): array
    {
        $class = $this->figures->classes($period, [$classId])[$classId] ?? null;
        $grades = [...$this->figures->grades->names(), null];
        $rows = $this->listed($class, $sectionId)->map(fn ($person) => $this->line($person) + [
            'subject' => collect($person['subjects'])->firstWhere('id', $subjectId),
        ])->filter(fn ($row) => $row['subject'] !== null);
        $marks = $rows->flatMap(fn ($row) => $row['subject']['marks']);

        return $this->header($period) + [
            'average' => StudentFigures::mean($rows->pluck('subject.score')),
            'quiz_average' => $this->average($rows->pluck('subject.quizzes')),
            'exams' => collect($class['exams'] ?? [])->map(function ($exam) use ($marks, $grades) {
                $papers = $marks->where('exam_id', $exam['id']);
                $sat = $papers->where('absent', false);
                if ($papers->isEmpty()) {
                    return null;
                }
                $passed = $sat->filter(fn ($mark) => $this->figures->grades->passes($mark['percent']))->count();

                return [
                    'id' => $exam['id'], 'name' => $exam['name'], 'date' => $exam['date'],
                    'sat' => $sat->count(), 'absent' => $papers->count() - $sat->count(),
                    'average' => $this->average($sat->pluck('percent')), 'highest' => $sat->max('percent'), 'lowest' => $sat->min('percent'),
                    'passed' => $passed, 'pass_rate' => $sat->isEmpty() ? null : round($passed / $sat->count() * 100, 1),
                    'grades' => collect($grades)->map(fn ($grade) => ['grade' => $grade, 'count' => $sat->where('grade', '===', $grade)->count()])
                        ->reject(fn ($row) => $row['grade'] === null && ! $row['count'])->values()->all(),
                ];
            })->filter()->values()->all(),
            'students' => $rows->sortBy([fn ($a, $b) => ($b['subject']['score'] ?? -1) <=> ($a['subject']['score'] ?? -1), ['name', 'asc']])->values()->all(),
        ];
    }

    /** Students who need help, most urgent first, with the reasons. */
    public function attention(Period $period, ?int $classId): array
    {
        $looked = 0;
        $students = [];
        foreach ($this->figures->classes($period, $classId ? [$classId] : null) as $class) {
            foreach ($this->listed($class, null) as $person) {
                $looked++;
                if ($signs = $this->signs($person)) {
                    $remarks = $this->remarks->for($person);
                    $students[] = $this->line($person) + [
                        'attendance' => $person['parts']['attendance'],
                        'level' => $person['band'] === 'needs_support' || $signs > 1 ? 'urgent' : 'watch',
                        'reasons' => array_slice($remarks['concerns'], 0, 3),
                        'suggestion' => $remarks['suggestions'][0]['text'] ?? null,
                    ];
                }
            }
        }

        return $this->header($period) + [
            'looked_at' => $looked,
            'students' => collect($students)->sortBy([
                fn ($a, $b) => ($a['level'] === 'urgent' ? 0 : 1) <=> ($b['level'] === 'urgent' ? 0 : 1),
                fn ($a, $b) => ($a['score'] ?? 101) <=> ($b['score'] ?? 101),
                ['name', 'asc'],
            ])->values()->all(),
        ];
    }

    /** Attendance by class, month and weekday, and the students who miss most. */
    public function attendance(Period $period, ?int $classId): array
    {
        $latest = DB::table('academic_session_history')->where('academic_session_id', $period->sessionId)->groupBy('student_id')->selectRaw('max(id) as id');
        $marks = fn () => $this->attendance->query('student', $period->from, $period->to)
            ->join('academic_session_history as history', 'history.student_id', '=', 'marks.student_id')
            ->joinSub($latest, 'latest', 'latest.id', '=', 'history.id')
            ->when($classId, fn ($query) => $query->where('history.class_id', $classId));

        $classes = $marks()->join('classes', 'classes.id', '=', 'history.class_id')
            ->groupBy('classes.id', 'classes.name', 'classes.numeric_name')->orderBy('classes.numeric_name')->orderBy('classes.id')
            ->addSelect('classes.id', 'classes.name')->get()
            ->map(fn ($row) => ['id' => $row->id, 'name' => $row->name] + AttendanceCounts::toApi($row));
        $months = $marks()->selectRaw("date_format(marks.date, '%Y-%m') as month")->groupByRaw("date_format(marks.date, '%Y-%m')")->orderBy('month')->get()
            ->map(fn ($row) => ['month' => $row->month] + AttendanceCounts::toApi($row));
        $weekdays = $marks()->selectRaw('weekday(marks.date) as weekday')->groupByRaw('weekday(marks.date)')->orderBy('weekday')->get()
            ->map(fn ($row) => ['weekday' => (int) $row->weekday + 1] + AttendanceCounts::toApi($row));

        $low = $marks()->join('students', 'students.id', '=', 'marks.student_id')->join('classes', 'classes.id', '=', 'history.class_id')
            ->leftJoin('sections', fn ($join) => $join->on('sections.id', '=', 'students.section_id')->on('sections.class_id', '=', 'history.class_id'))
            ->where('students.active', 1)
            ->groupBy('students.id', 'students.name', 'students.gr_no', 'classes.name', 'sections.name')
            ->havingRaw('present / (present + absent + on_leave) * 100 < ?', [$this->settings['attendance']['low']])
            ->orderByRaw('present / (present + absent + on_leave)')->orderBy('students.name')
            ->addSelect('students.id', 'students.name', 'students.gr_no', 'classes.name as class_name', 'sections.name as section_name')->get();

        return $this->header($period) + [
            'total' => AttendanceCounts::total($classes),
            'classes' => $classes->all(),
            'months' => $months->all(),
            'weekdays' => $weekdays->all(),
            'low_count' => $low->count(),
            'low' => $low->take(self::LOW_ATTENDANCE)->map(fn ($row) => [
                'id' => $row->id, 'name' => $row->name, 'gr_no' => $row->gr_no ?: null, 'class' => trim("{$row->class_name} {$row->section_name}"),
            ] + AttendanceCounts::toApi($row))->values()->all(),
        ];
    }

    /** The period and the limits the report was made with, so the page can explain them. */
    private function header(Period $period): array
    {
        return ['period' => $period->toApi(), 'rules' => $this->rules];
    }

    private function withRemarks(array $person): array
    {
        return $person + ['remarks' => $this->remarks->for($person)];
    }

    private function listed(?array $class, ?int $sectionId): Collection
    {
        return collect($class['students'] ?? [])->where('listed', true)
            ->when($sectionId, fn ($students) => $students->where('student.section.id', $sectionId))->values();
    }

    /** A student in a list. */
    private function line(array $person): array
    {
        $student = $person['student'];

        return [
            'id' => $student['id'], 'name' => $student['name'], 'gr_no' => $student['gr_no'], 'photo_url' => $student['photo_url'],
            'class' => trim("{$student['class']['name']} " . ($student['section']['name'] ?? '')),
            'score' => $person['score'], 'band' => $person['band'],
        ];
    }

    private function bands(Collection $students): array
    {
        return collect(Scores::BANDS)->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'count' => $students->where('band', $key)->count()])->values()->all();
    }

    /** How many warning signs a student shows: a low score, low attendance, weak subjects, a falling result or low ratings. */
    private function signs(array $person): int
    {
        $sat = collect($person['exams'])->where('absent', false)->values();

        return count(array_filter([
            $person['band'] === 'needs_support',
            ($person['parts']['attendance'] ?? 100) < $this->settings['attendance']['low'],
            collect($person['subjects'])->where('status', 'needs_work')->count() > 1,
            $sat->count() > 1 && $sat[$sat->count() - 2]['percent'] - $sat->last()['percent'] >= $this->settings['subjects']['drop'],
            ($person['parts']['reviews'] ?? 5) <= 2.5,
            collect($person['exams'])->contains('absent', true),
        ]));
    }

    private function average(iterable $values): ?float
    {
        $values = collect($values)->whereNotNull();

        return $values->isEmpty() ? null : round($values->avg(), 1);
    }
}
