<?php

namespace App\Services\Performance;

use App\Model\StudentReview;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Everything the student reports show, worked out for whole classes at once: one query per source, however
 * many students there are. A student's class is the one of the session; the section is today's.
 *
 *  - Exams: the active exams that started in the period. Percentages match the result card, where a paper
 *    missed completely counts as 0; in the subject's own figures it is left out and shown as absent.
 *  - Quizzes: the average percentage of the quizzes the student sat. Missed ones are counted, not averaged.
 *  - Ratings: the average of the monthly reviews of the period.
 */
class StudentFigures
{
    private array $settings;

    private Scores $scores;

    private int $decimals;

    public readonly GradeScale $grades;

    public function __construct(PerformanceSettings $settings, private AttendanceCounts $attendance)
    {
        $this->settings = $settings->all();
        $this->scores = new Scores($this->settings);
        $this->grades = GradeScale::load((float) $this->settings['pass_mark']);
        $this->decimals = (int) (tenancy()->tenant->system_info['general']['percentage_decimal_places'] ?? config('systemInfo.general.percentage_decimal_places', 2));
    }

    /**
     * @param ?list<int> $classIds Null for the whole school.
     * @return array<int, array{class: array, exams: list<array>, subjects: list<array>, average: ?int, students: list<array>}> By class id.
     */
    public function classes(Period $period, ?array $classIds = null): array
    {
        $students = $this->students($period, $classIds);
        $ids = $students->keys()->all();
        $exams = $this->exams($period);
        $results = $this->results($exams->keys()->all(), $classIds, $students);
        $quizzes = $this->quizzes($period, $classIds, $students);
        $attendance = $this->attendance->perPerson('student', $period->from, $period->to, $ids);
        $reviews = $this->reviews($period, $ids);
        $names = DB::table('subjects')->when($classIds !== null, fn ($query) => $query->whereIn('class_id', $classIds ?: [0]))->pluck('name', 'id');

        return $students->groupBy('class_id')->map(function (Collection $group) use ($exams, $results, $quizzes, $attendance, $reviews, $names) {
            $people = $group->map(fn ($student) => $this->person(
                $student, $exams, $results[$student->id] ?? [], $quizzes[$student->id] ?? [],
                $attendance[$student->id] ?? null, $reviews[$student->id] ?? null, $names,
            ))->values();

            return $this->compare($group->first(), $people, $exams);
        })->keyBy(fn ($class) => $class['class']['id'])->all();
    }

    private function students(Period $period, ?array $classIds): Collection
    {
        // Someone moved to another class within the session counts in the class they moved to.
        $latest = DB::table('academic_session_history')->where('academic_session_id', $period->sessionId)
            ->groupBy('student_id')->selectRaw('max(id) as id');

        return DB::table('academic_session_history as history')
            ->joinSub($latest, 'latest', 'latest.id', '=', 'history.id')
            ->join('students', 'students.id', '=', 'history.student_id')
            ->join('classes', 'classes.id', '=', 'history.class_id')
            ->leftJoin('sections', fn ($join) => $join->on('sections.id', '=', 'students.section_id')->on('sections.class_id', '=', 'history.class_id'))
            ->when($classIds !== null, fn ($query) => $query->whereIn('history.class_id', $classIds ?: [0]))
            ->orderBy('classes.numeric_name')->orderBy('classes.id')->orderBy('students.name')->orderBy('students.id')
            ->get([
                'students.id', 'students.name', 'students.gr_no', 'students.father_name', 'students.image_dir',
                'history.class_id', 'classes.name as class_name', 'sections.id as section_id', 'sections.name as section_name',
                'students.active', 'students.date_of_enrolled', 'students.date_of_leaving',
            ])->each(function ($student) use ($period) {
                $student->listed = $student->date_of_enrolled <= $period->to && ($student->active || $student->date_of_leaving >= $period->from);
            })->keyBy('id');
    }

    private function exams(Period $period): Collection
    {
        return DB::table('exams')->where('academic_session_id', $period->sessionId)->where('active', 1)
            ->whereBetween('start_date', [$period->from, $period->to])
            ->orderBy('start_date')->orderBy('id')->get(['id', 'name', 'start_date'])->keyBy('id');
    }

    /** @return array<int, array<int, array<int, array{obtained: float, total: float, absent: bool}>>> By student, exam and subject. */
    private function results(array $examIds, ?array $classIds, Collection $students): array
    {
        $results = [];
        $rows = DB::table('student_results as result')
            ->join('subject_result_attributes as sheet', 'sheet.id', '=', 'result.subject_result_attribute_id')
            ->whereIn('result.exam_id', $examIds ?: [0])->where('sheet.total_marks', '>', 0)
            ->when($classIds !== null, fn ($query) => $query->whereIn('sheet.class_id', $classIds ?: [0]))
            ->get(['result.student_id', 'result.exam_id', 'result.subject_id', 'sheet.class_id', 'sheet.total_marks', 'result.total_obtain_marks', 'result.obtain_marks']);
        foreach ($rows as $row) {
            if ($students->get($row->student_id)?->class_id === $row->class_id) {
                $results[$row->student_id][$row->exam_id][$row->subject_id] = [
                    'obtained' => (float) $row->total_obtain_marks, 'total' => (float) $row->total_marks, 'absent' => $this->missed($row->obtain_marks),
                ];
            }
        }

        return $results;
    }

    /** True when the student was marked absent for every part of the paper. */
    private function missed(?string $marks): bool
    {
        $parts = json_decode((string) $marks, true);
        if (! is_array($parts) || ! $parts) {
            return false;
        }
        foreach ($parts as $part) {
            if (! is_array($part) || filter_var($part['attendance'] ?? true, FILTER_VALIDATE_BOOLEAN)) {
                return false;
            }
        }

        return true;
    }

    /** @return array<int, list<array{subject: ?int, percent: ?float}>> By student; percent null when they missed it. */
    private function quizzes(Period $period, ?array $classIds, Collection $students): array
    {
        $quizzes = [];
        $rows = DB::table('quiz_result as result')->join('quizzes as quiz', 'quiz.id', '=', 'result.quiz_id')
            ->where('quiz.academic_session_id', $period->sessionId)->whereBetween('quiz.date', [$period->from, $period->to])
            ->when($classIds !== null, fn ($query) => $query->whereIn('quiz.class_id', $classIds ?: [0]))
            ->get(['result.student_id', 'quiz.class_id', 'quiz.subject_id', 'quiz.total_marks', 'result.obtain_marks', 'result.present']);
        foreach ($rows as $row) {
            if ((float) $row->total_marks > 0 && $students->get($row->student_id)?->class_id === $row->class_id) {
                $quizzes[$row->student_id][] = [
                    'subject' => $row->subject_id, 'percent' => $row->present ? min(100, (float) $row->obtain_marks / (float) $row->total_marks * 100) : null,
                ];
            }
        }

        return $quizzes;
    }

    /** @return array<int, array{average: float, months: int, points: list<array>, comment: ?array}> By student. */
    private function reviews(Period $period, array $ids): array
    {
        return StudentReview::query()->whereIntegerInRaw('student_id', $ids ?: [0])
            ->whereBetween('month', [Carbon::parse($period->from)->startOfMonth()->toDateString(), $period->to])
            ->orderBy('month')->get()->groupBy('student_id')->map(function (Collection $months) {
                $points = collect(StudentReview::POINTS)->map(fn ($label, $key) => [
                    'key' => $key, 'label' => $label, 'average' => round($months->avg($key), 1),
                ])->values()->all();
                $comment = $months->last(fn ($review) => filled($review->comment));

                return [
                    'average' => round($months->avg(fn ($review) => array_sum($review->ratings()) / count(StudentReview::POINTS)), 1),
                    'months' => $months->count(),
                    'points' => $points,
                    'comment' => $comment ? ['month' => substr($comment->month, 0, 7), 'text' => $comment->comment] : null,
                ];
            })->all();
    }

    private function person(object $student, Collection $exams, array $results, array $quizzes, ?array $attendance, ?array $reviews, Collection $names): array
    {
        $sat = collect($quizzes)->whereNotNull('percent');
        $examRows = [];
        foreach ($exams as $exam) {
            if ($papers = $results[$exam->id] ?? []) {
                $examRows[] = $this->exam($exam, $papers);
            }
        }
        $counted = collect($examRows)->where('absent', false);
        $parts = [
            'exams' => $counted->sum('total') > 0 ? round($counted->sum('obtained') / $counted->sum('total') * 100, $this->decimals) : null,
            'quizzes' => $sat->isEmpty() ? null : round($sat->avg('percent'), 1),
            'attendance' => $attendance['percent'] ?? null,
            'reviews' => $reviews ? $reviews['average'] / StudentReview::HIGHEST * 100 : null,
        ];
        $score = $this->scores->student($parts);

        return [
            'student' => [
                'id' => $student->id, 'name' => $student->name, 'gr_no' => $student->gr_no ?: null, 'father_name' => $student->father_name ?: null,
                'photo_url' => $student->image_dir ? url("spa-api/v1/students/{$student->id}/photo") : null,
                'class' => ['id' => $student->class_id, 'name' => $student->class_name],
                'section' => $student->section_id ? ['id' => $student->section_id, 'name' => $student->section_name] : null,
            ],
            'listed' => $student->listed,
            'score' => $score,
            'band' => $this->scores->band($score),
            'parts' => ['exams' => $parts['exams'], 'quizzes' => $parts['quizzes'], 'attendance' => $parts['attendance'], 'reviews' => $reviews['average'] ?? null],
            'subjects' => $this->subjects($exams, $results, $quizzes, $names),
            'exams' => $examRows,
            'quizzes' => ['taken' => $sat->count(), 'missed' => count($quizzes) - $sat->count()],
            'attendance' => $attendance,
            'reviews' => $reviews,
        ];
    }

    private function exam(object $exam, array $papers): array
    {
        $papers = collect($papers);
        $absent = $papers->every('absent');
        $percent = $absent ? null : round($papers->sum('obtained') / $papers->sum('total') * 100, $this->decimals);

        return [
            'id' => $exam->id, 'name' => $exam->name, 'date' => $exam->start_date,
            'obtained' => round($papers->sum('obtained'), 2), 'total' => $papers->sum('total'),
            'percent' => $percent, 'absent' => $absent, 'class_average' => null,
            'grade' => $absent ? null : $this->grades->forExam($percent, $papers->map(fn ($paper) => $paper['obtained'] / $paper['total'] * 100)),
        ];
    }

    /** Each subject with marks: its exams, quizzes and score. What needs the class is added by compare(). */
    private function subjects(Collection $exams, array $results, array $quizzes, Collection $names): array
    {
        $quizzes = collect($quizzes)->whereNotNull('subject')->whereNotNull('percent')->groupBy('subject');
        $ids = collect($results)->flatMap(fn ($papers) => array_keys($papers))->merge($quizzes->keys())->unique();

        return $ids->filter(fn ($id) => $names->has($id))->map(function ($id) use ($exams, $results, $quizzes, $names) {
            $marks = [];
            foreach ($exams as $exam) {
                if ($paper = $results[$exam->id][$id] ?? null) {
                    $percent = $paper['absent'] ? null : $paper['obtained'] / $paper['total'] * 100;
                    $marks[] = [
                        'exam_id' => $exam->id, 'obtained' => $paper['obtained'], 'total' => $paper['total'], 'absent' => $paper['absent'],
                        'percent' => $percent === null ? null : round($percent, 1), 'grade' => $this->grades->for($percent),
                    ];
                }
            }
            $sat = collect($marks)->where('absent', false)->values();
            $exam = $sat->isEmpty() ? null : $sat->sum('obtained') / $sat->sum('total') * 100;
            $quiz = $quizzes->has($id) ? $quizzes[$id]->avg('percent') : null;

            return [
                'id' => (int) $id, 'name' => $names[$id],
                'exams' => $exam === null ? null : round($exam, 1),
                'quizzes' => $quiz === null ? null : round($quiz, 1),
                'score' => $this->scores->subject($exam, $quiz),
                'change' => $sat->count() > 1 ? round($sat->last()['percent'] - $sat[$sat->count() - 2]['percent'], 1) : null,
                'marks' => $marks,
                'class_average' => null, 'status' => 'absent', 'reasons' => [],
            ];
        })->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
    }

    /** Works out the class averages and sets each student's figures against them. */
    private function compare(object $first, Collection $people, Collection $exams): array
    {
        $subjects = $people->flatMap(fn ($person) => $person['subjects'])->groupBy('id')->map(function (Collection $rows) {
            $scores = $rows->pluck('score')->whereNotNull();

            return ['id' => $rows[0]['id'], 'name' => $rows[0]['name'], 'average' => $scores->isEmpty() ? null : round($scores->avg(), 1)];
        });
        $examRows = $people->flatMap(fn ($person) => $person['exams'])->whereNotNull('percent')->groupBy('id')->map(fn ($rows) => round($rows->avg('percent'), 1));

        return [
            'class' => ['id' => $first->class_id, 'name' => $first->class_name],
            'exams' => $exams->filter(fn ($exam) => $examRows->has($exam->id))->map(fn ($exam) => [
                'id' => $exam->id, 'name' => $exam->name, 'date' => $exam->start_date, 'average' => $examRows[$exam->id],
            ])->values()->all(),
            'subjects' => $subjects->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values()->all(),
            'average' => self::mean($people->pluck('score')),
            'students' => $people->map(function ($person) use ($subjects, $examRows) {
                foreach ($person['exams'] as &$exam) {
                    $exam['class_average'] = $examRows[$exam['id']] ?? null;
                }
                foreach ($person['subjects'] as &$subject) {
                    $subject['class_average'] = $subjects[$subject['id']]['average'];
                    if ($subject['score'] !== null) {
                        $subject = [...$subject, ...$this->scores->subjectStatus($subject['score'], $subject['class_average'], $subject['change'])];
                    }
                }

                return $person;
            })->values()->all(),
        ];
    }

    /** The average as a whole number, of the values there are. */
    public static function mean(iterable $values): ?int
    {
        $values = collect($values)->whereNotNull();

        return $values->isEmpty() ? null : (int) round($values->avg());
    }
}
