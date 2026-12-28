<?php

namespace App\Services\Exams;

use App\Model\Exam;
use App\Model\ExamRemark;
use App\Model\Student;
use App\Model\StudentResult;
use App\Model\Subject;
use App\Model\SubjectResultAttribute;
use Illuminate\Database\Eloquent\Collection;

/**
 * An exam's marks: who sits it, each subject's parts, and reading and saving a student's marks. Used by
 * the one-subject sheet and the whole-class grid, so both follow the same rules.
 */
class ExamMarks
{
    public function subjects(int $classId): Collection
    {
        return Subject::query()->where('class_id', $classId)->where('examinable', 1)->orderBy('id')->get(['id', 'name', 'class_id', 'default_attributes']);
    }

    /** The class list of the exam's session: students still studying, or who left after the exam began. */
    public function students(Exam $exam, int $classId): Collection
    {
        return Student::query()
            ->join('academic_session_history as history', 'students.id', '=', 'history.student_id')
            ->where('history.academic_session_id', $exam->academic_session_id)
            ->where('history.class_id', $classId)
            ->where(fn ($query) => $query->where('students.active', 1)->orWhere('students.date_of_leaving', '>=', $exam->getRawOriginal('start_date')))
            ->orderBy('students.name')
            ->get(['students.id', 'students.name', 'students.gr_no', 'students.section_id']);
    }

    /** @return list<array{name: string, marks: int}> */
    public function parts(Subject $subject, ?SubjectResultAttribute $sheet): array
    {
        $source = $sheet ? json_decode(json_encode($sheet->attributes), true) : ($subject->default_attributes ?? []);
        $parts = collect($source ?: [])
            ->filter(fn ($part) => ! empty($part['name']))
            ->map(fn ($part) => ['name' => (string) $part['name'], 'marks' => (int) ($part['marks'] ?? 0)])
            ->values()->all();

        return $parts ?: [['name' => 'Marks', 'marks' => 100]];
    }

    /**
     * A student's saved marks, part by part, or null when nothing is saved.
     *
     * @param  list<array{name: string, marks: int}>  $parts
     * @return list<array{marks: ?float, present: bool}>|null
     */
    public function read(?StudentResult $result, array $parts): ?array
    {
        if ($result === null) {
            return null;
        }
        $saved = collect(json_decode(json_encode($result->obtain_marks), true))->keyBy('name');

        return array_map(fn ($part) => [
            'marks' => isset($saved[$part['name']]) ? (float) $saved[$part['name']]['marks'] : null,
            'present' => isset($saved[$part['name']]) ? filter_var($saved[$part['name']]['attendance'] ?? true, FILTER_VALIDATE_BOOLEAN) : true,
        ], $parts);
    }

    /** One save at a time for an exam, so two people saving together cannot mix. Call it inside a transaction. */
    public function lock(Exam $exam): void
    {
        Exam::query()->whereKey($exam->id)->lockForUpdate()->first(['id']);
    }

    /**
     * Saves one subject's marks. $rows: student id => marks of every part, or null to remove their marks.
     *
     * @param  list<array{name: string, marks: int}>  $parts
     * @param  array<int, list<array{name: string, marks: float, attendance: bool}>|null>  $rows
     */
    public function write(Exam $exam, Subject $subject, array $parts, array $rows, int $userId): void
    {
        $sheet = SubjectResultAttribute::query()->firstOrNew(['subject_id' => $subject->id, 'class_id' => $subject->class_id, 'exam_id' => $exam->id]);
        $sheet->total_marks = array_sum(array_column($parts, 'marks'));
        $sheet->attributes = $parts;
        $sheet->save();

        foreach ($rows as $studentId => $marks) {
            if ($marks === null) {
                StudentResult::query()->where(['subject_result_attribute_id' => $sheet->id, 'student_id' => $studentId])->delete();
                continue;
            }
            $remark = ExamRemark::query()->firstOrCreate(
                ['exam_id' => $exam->id, 'class_id' => $subject->class_id, 'student_id' => $studentId],
                ['remarks' => '', 'rank' => 0],
            );
            $result = StudentResult::query()->firstOrNew(['subject_result_attribute_id' => $sheet->id, 'student_id' => $studentId]);
            $result->fill([
                'exam_remark_id' => $remark->id,
                'subject_id' => $subject->id,
                'exam_id' => $exam->id,
                'obtain_marks' => $marks,
                'total_obtain_marks' => array_sum(array_column($marks, 'marks')),
            ]);
            if ($result->exists) {
                $result->updated_by = $userId;
            }
            $result->save();
        }
    }
}
