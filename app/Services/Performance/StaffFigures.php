<?php

namespace App\Services\Performance;

use App\Model\StaffAppraisal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Everything the staff reports need, for one person or for all teachers or employees, with one query per source.
 *
 * Subjects, classes and the timetable name today's teacher only, so a past session's results show under the
 * teacher who has the subject now.
 */
class StaffFigures
{
    private const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    private Scores $scores;

    public function __construct(PerformanceSettings $settings, private StudentFigures $students, private AttendanceCounts $attendance)
    {
        $this->scores = new Scores($settings->all());
    }

    /**
     * @param 'teacher'|'employee' $kind
     * @return list<array> Everyone who had joined by the end of the period, or only the one asked for.
     */
    public function people(string $kind, Period $period, ?int $id = null): array
    {
        $staff = $this->staff($kind, $period, $id);
        $ids = $staff->pluck('id')->all();
        $attendance = $this->attendance->perPerson($kind, $period->from, $period->to, $ids);
        $appraisals = $this->appraisals($kind, $period, $ids);
        $teaching = $kind === 'teacher' ? $this->teaching($period, $ids, $id !== null) : [];

        return $staff->map(function ($person) use ($kind, $attendance, $appraisals, $teaching) {
            $days = $attendance[$person->id] ?? null;
            $appraisal = $appraisals[$person->id] ?? null;
            ['teaching' => $classes, 'records' => $records] = $teaching[$person->id] ?? ['teaching' => null, 'records' => null];
            $parts = [
                'appraisal' => $appraisal ? $appraisal['average'] / StaffAppraisal::HIGHEST * 100 : null,
                'attendance' => $days['percent'] ?? null,
                'results' => $classes['results'] ?? null,
                'records' => $records['percent'] ?? null,
            ];
            $score = $this->scores->staff($kind, $parts);

            return [
                'person' => [
                    'id' => $person->id, 'kind' => $kind, 'name' => $person->name, 'job' => $person->job ?: null, 'joined' => $person->joined,
                    'photo_url' => $person->photo ? url("spa-api/v1/{$kind}s/{$person->id}/photo") : null,
                ],
                'score' => $score,
                'band' => $this->scores->band($score),
                'parts' => ['appraisal' => $appraisal['average'] ?? null] + $parts,
                'attendance' => $days,
                'appraisal' => $appraisal,
                'teaching' => $classes,
                'records' => $records,
            ];
        })->all();
    }

    private function staff(string $kind, Period $period, ?int $id): Collection
    {
        [$job, $photo] = $kind === 'teacher' ? ['subject', 'image_dir'] : ['role', 'img_dir'];

        return DB::table("{$kind}s")
            ->when($kind === 'employee', fn ($query) => $query->where('id', '<>', 1)) // The Developer account, as Employee::notDeveloper().
            ->when($id !== null, fn ($query) => $query->where('id', $id), fn ($query) => $query
                ->where(fn ($joined) => $joined->whereNull('date_of_joining')->orWhere('date_of_joining', '<=', $period->to)))
            ->orderBy('name')->orderBy('id')->get(['id', 'name', "{$job} as job", "{$photo} as photo", 'date_of_joining as joined']);
    }

    /** @return array<int, array> By person: the average of the period, each point, and the list. */
    private function appraisals(string $kind, Period $period, array $ids): array
    {
        return StaffAppraisal::query()->with('creator:id,name')->where('person_type', $kind)->whereIntegerInRaw('person_id', $ids ?: [0])
            ->whereBetween('date', [$period->from, $period->to])->orderBy('date')->get()->groupBy('person_id')
            ->map(function (Collection $rows) use ($kind) {
                $last = $rows->last(fn ($row) => filled($row->comment));

                return [
                    'average' => round($rows->avg(fn ($row) => $row->average()), 1),
                    'count' => $rows->count(),
                    'points' => collect(StaffAppraisal::POINTS[$kind])->map(fn ($label, $key) => [
                        'key' => $key, 'label' => $label, 'average' => round((float) $rows->avg(fn ($row) => $row->ratings[$key] ?? null), 1),
                    ])->values()->all(),
                    'comment' => $last ? ['date' => $last->date, 'text' => $last->comment] : null,
                    'history' => $rows->map(fn ($row) => ['id' => $row->id, 'date' => $row->date, 'average' => round($row->average(), 1), 'by' => $row->creator?->name])->values()->all(),
                ];
            })->all();
    }

    /** @return array<int, array{teaching: array, records: array}> By teacher. */
    private function teaching(Period $period, array $ids, bool $one): array
    {
        $subjects = DB::table('subjects')->whereIntegerInRaw('teacher_id', $ids ?: [0])->orderBy('class_id')->orderBy('id')->get(['id', 'name', 'class_id', 'teacher_id', 'examinable'])->groupBy('teacher_id');
        $homes = $this->homes($ids);
        $periods = DB::table('routines')->whereNotNull('teacher_id')->groupBy('teacher_id', 'day')->selectRaw('teacher_id, day, count(*) as periods')->get()->groupBy('teacher_id');
        $classIds = $one ? $subjects->flatten(1)->pluck('class_id')->merge($homes->flatten(1)->pluck('class_id'))->unique()->values()->all() : null;
        $classes = $this->students->classes($period, $classIds);
        $owners = DB::table('subjects')->pluck('teacher_id', 'id');
        $records = $this->recordSources($period, $classes);
        $average = $periods->isEmpty() ? null : round($periods->avg(fn ($days) => $days->sum('periods')), 1);

        $teaching = [];
        foreach ($ids as $id) {
            $own = $subjects->get($id, collect());
            $rows = $own->map(fn ($subject) => $this->subject($subject, $classes[$subject->class_id] ?? null, $owners))->filter()->values();
            $week = collect($periods->get($id, []))->pluck('periods', 'day');
            $teaching[$id] = [
                'teaching' => [
                    'periods' => (int) $week->sum(), 'periods_average' => $average,
                    'days' => collect(self::DAYS)->map(fn ($day) => ['day' => $day, 'periods' => (int) ($week[$day] ?? 0)])
                        ->reject(fn ($row) => ! $row['periods'] && in_array($row['day'], ['Saturday', 'Sunday'], true))->values()->all(),
                    'subjects' => $rows->map(fn ($row) => array_diff_key($row, ['results' => true]))->all(),
                    'average' => $this->perStudent($rows, 'average'), 'others' => $this->perStudent($rows, 'others'), 'pass_rate' => $this->perStudent($rows, 'pass_rate'),
                    'results' => $this->perStudent($rows, 'results'),
                ],
                'records' => $this->records($own, $homes->get($id, collect()), $classes, $records, $id),
            ];
        }

        return $teaching;
    }

    /** Whole classes and single sections they are the class teacher of. */
    private function homes(array $ids): Collection
    {
        $classes = DB::table('classes')->whereIntegerInRaw('teacher_id', $ids ?: [0])->get(['teacher_id', 'id as class_id'])->each(fn ($row) => $row->section_id = null);
        $sections = DB::table('sections')->whereIntegerInRaw('teacher_id', $ids ?: [0])->get(['teacher_id', 'class_id', 'id as section_id']);

        return $classes->concat($sections)->groupBy('teacher_id');
    }

    /** One subject beside the same class in the subjects of other teachers. Null without any marks. */
    private function subject(object $subject, ?array $class, Collection $owners): ?array
    {
        $figures = collect($class['subjects'] ?? [])->firstWhere('id', $subject->id);
        if (! $figures || $figures['average'] === null) {
            return null;
        }
        $others = collect($class['subjects'])->filter(fn ($row) => $row['average'] !== null && (int) ($owners[$row['id']] ?? 0) !== (int) $subject->teacher_id)->avg('average');
        $rows = collect($class['students'])->flatMap(fn ($person) => $person['subjects'])->where('id', $subject->id)->whereNotNull('score');
        $marks = $rows->flatMap(fn ($row) => $row['marks'])->where('absent', false);
        $exams = collect($class['exams'])->map(fn ($exam) => $marks->where('exam_id', $exam['id'])->avg('percent'))->reject(fn ($percent) => $percent === null)->values();

        return [
            'id' => (int) $subject->id, 'name' => $subject->name, 'class' => $class['class']['name'], 'students' => $rows->count(),
            'average' => round($figures['average'], 1),
            'others' => $others === null ? null : round($others, 1),
            'pass_rate' => $marks->isEmpty() ? null : round($marks->filter(fn ($mark) => $this->students->grades->passes($mark['percent']))->count() / $marks->count() * 100, 1),
            'before' => $exams->count() > 1 ? round($exams[$exams->count() - 2], 1) : null,
            'now' => $exams->isEmpty() ? null : round($exams->last(), 1),
            'results' => $this->scores->results($figures['average'], $others),
        ];
    }

    /** The average of a column over the subjects, a big class counting for more. */
    private function perStudent(Collection $rows, string $key): ?float
    {
        $rows = $rows->whereNotNull($key);
        $students = $rows->sum('students');

        return $students ? round($rows->sum(fn ($row) => $row[$key] * $row['students']) / $students, 1) : null;
    }

    /** What was recorded in the school in the period. */
    private function recordSources(Period $period, array $classes): array
    {
        // Marks are due once an exam is over, for the classes that sit it (some marks are entered).
        $exams = DB::table('exams')->where('academic_session_id', $period->sessionId)->where('active', 1)
            ->where('start_date', '>=', $period->from)->where('end_date', '<=', $period->to)->orderBy('start_date')->pluck('name', 'id');
        $sheets = DB::table('student_results as result')->join('subject_result_attributes as sheet', 'sheet.id', '=', 'result.subject_result_attribute_id')
            ->whereIn('result.exam_id', $exams->keys()->all() ?: [0])->distinct()->get(['result.exam_id', 'sheet.class_id', 'result.subject_id']);
        $listed = collect($classes)->flatMap(fn ($class) => $class['students'])->where('listed', true)->pluck('student');
        $months = fn ($query) => $query->whereBetween('month', [Carbon::parse($period->from)->startOfMonth()->toDateString(), $period->to]);

        return [
            'exams' => $exams,
            'sat' => $sheets->map(fn ($row) => "{$row->exam_id}-{$row->class_id}")->unique()->flip(),
            'entered' => $sheets->map(fn ($row) => "{$row->exam_id}-{$row->subject_id}")->flip(),
            'quizzes' => DB::table('quizzes')->where('academic_session_id', $period->sessionId)->whereBetween('date', [$period->from, $period->to])->get(['id', 'subject_id', 'teacher_id']),
            // Ratings are due in the months the school rates students at all, so not in the holidays.
            'months' => $months(DB::table('student_reviews'))->distinct()->orderBy('month')->pluck('month'),
            'reviews' => $months(DB::table('student_reviews'))->get(['student_id', 'month'])->groupBy('student_id'),
            'students' => $listed,
            'enrolled' => DB::table('students')->whereIntegerInRaw('id', $listed->pluck('id')->all() ?: [0])->pluck('date_of_enrolled', 'id'),
        ];
    }

    /** Marks entered, quizzes held and monthly ratings filled in. A part the school does not use is null. */
    private function records(Collection $subjects, Collection $homes, array $classes, array $sources, int $teacher): array
    {
        $examined = $subjects->where('examinable', 1);
        $missing = [];
        $expected = 0;
        foreach ($sources['exams'] as $exam => $name) {
            foreach ($examined->filter(fn ($subject) => $sources['sat']->has("{$exam}-{$subject->class_id}")) as $subject) {
                $expected++;
                if (! $sources['entered']->has("{$exam}-{$subject->id}")) {
                    $missing[] = ['exam' => $name, 'subject' => $subject->name, 'class' => $classes[$subject->class_id]['class']['name'] ?? ''];
                }
            }
        }
        $marks = $expected ? ['done' => $expected - count($missing), 'expected' => $expected, 'missing' => $missing] : null;

        $quizzes = null;
        if ($sources['quizzes']->isNotEmpty() && $examined->isNotEmpty()) {
            $own = $examined->pluck('id');
            $covered = $sources['quizzes']->pluck('subject_id')->filter()->intersect($own)->unique();
            $quizzes = [
                'held' => $sources['quizzes']->filter(fn ($quiz) => (int) $quiz->teacher_id === $teacher || $own->contains($quiz->subject_id))->count(),
                'done' => $covered->count(), 'expected' => $examined->count(),
                'missing' => $examined->whereNotIn('id', $covered)->map(fn ($subject) => $subject->name . ' (' . ($classes[$subject->class_id]['class']['name'] ?? '–') . ')')->values()->all(),
            ];
        }

        $reviews = null;
        if ($homes->isNotEmpty() && $sources['months']->isNotEmpty()) {
            $students = $sources['students']->filter(fn ($student) => $homes->contains(fn ($home) => (int) $home->class_id === (int) $student['class']['id']
                && ($home->section_id === null || (int) $home->section_id === (int) ($student['section']['id'] ?? 0))));
            $reviews = ['done' => 0, 'expected' => 0];
            foreach ($students as $student) {
                $due = $sources['months']->filter(fn ($month) => $sources['enrolled'][$student['id']] <= Carbon::parse($month)->endOfMonth()->toDateString());
                $reviews['expected'] += $due->count();
                $reviews['done'] += $due->intersect(collect($sources['reviews']->get($student['id']))->pluck('month'))->count();
            }
            $reviews = $reviews['expected'] ? $reviews : null;
        }

        $shares = collect([$marks, $quizzes, $reviews])->filter()->map(fn ($part) => $part['done'] / $part['expected'] * 100);

        return ['percent' => $shares->isEmpty() ? null : round($shares->avg(), 1), 'marks' => $marks, 'quizzes' => $quizzes, 'reviews' => $reviews];
    }
}
