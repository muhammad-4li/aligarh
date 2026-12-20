<?php

namespace App\Http\Controllers\Spa\Print;

use App\Http\Controllers\Admin\ExamReportController;
use App\Http\Controllers\Controller;
use App\Model\AcademicSessionHistory;
use App\Model\Exam;
use App\Model\ExamRemark;
use App\Model\SubjectResultAttribute;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Printable exam reports for the new UI (D23). They open in a new tab and use the school's print
 * templates (resources/views/admin/printable, with any school's own versions), so the numbers, ranks
 * and layouts stay exactly as before. These are GET links; the checks here turn the classic screen's
 * redirects into a plain "nothing to print" page.
 */
class ExamPrintController extends Controller
{
    public function tabulation(Request $request): Response
    {
        $data = $this->check($request, ['exam' => ['required', 'integer'], 'class' => ['required', 'integer', Rule::exists('classes', 'id')]]);
        $exam = $this->exams($request, [$data['exam']])->first();
        if (! $exam || ! ExamRemark::query()->where(['exam_id' => $exam->id, 'class_id' => $data['class']])->exists()) {
            return $this->nothing('No marks are entered for this class in this exam yet.');
        }

        return $this->legacy($request, 'POST', fn (ExamReportController $reports, Request $legacy) => $reports->GetExamTabulation($legacy));
    }

    public function awardList(Request $request): Response
    {
        $data = $this->check($request, [
            'exam' => ['required', 'integer'],
            'class' => ['required', 'integer', Rule::exists('classes', 'id')],
            'subject' => ['required', 'integer', Rule::exists('subjects', 'id')],
        ]);
        $exam = $this->exams($request, [$data['exam']])->first();
        if (! $exam || ! SubjectResultAttribute::query()->where(['exam_id' => $exam->id, 'class_id' => $data['class'], 'subject_id' => $data['subject']])->exists()) {
            return $this->nothing('No marks are entered for this subject in this exam yet.');
        }

        return $this->legacy($request, 'POST', fn (ExamReportController $reports, Request $legacy) => $reports->AwardList($legacy));
    }

    public function averageResult(Request $request): Response
    {
        $data = $this->check($request, ['exams' => ['required', 'array', 'min:1'], 'exams.*' => ['integer'], 'class' => ['required', 'integer', Rule::exists('classes', 'id')]]);
        $exams = $this->exams($request, $data['exams']);
        if ($exams->count() !== count(array_unique($data['exams']))) {
            return $this->nothing('One of the chosen exams is not an exam of the session you are working in.');
        }

        return $this->legacy($request, 'POST', fn (ExamReportController $reports, Request $legacy) => $reports->AverageResult($legacy));
    }

    public function transcript(Request $request): Response
    {
        $data = $this->check($request, ['exams' => ['required', 'array', 'min:1'], 'exams.*' => ['integer'], 'student_id' => ['required', 'integer', Rule::exists('students', 'id')]]);
        $exams = $this->exams($request, $data['exams']);
        $history = AcademicSessionHistory::query()->where(['student_id' => $data['student_id'], 'academic_session_id' => $request->user()->academic_session])->first();
        if (! $history) {
            return $this->nothing('This student is not in a class in the session you are working in.');
        }
        $missing = $exams->first(fn (Exam $exam) => ! ExamRemark::query()->where(['exam_id' => $exam->id, 'student_id' => $data['student_id'], 'class_id' => $history->class_id])->exists());
        if ($exams->count() !== count(array_unique($data['exams'])) || $missing) {
            return $this->nothing($missing ? "The student has no marks in {$missing->name}." : 'One of the chosen exams is not an exam of the session you are working in.');
        }

        return $this->legacy($request, 'POST', fn (ExamReportController $reports, Request $legacy) => $reports->ResultTranscript($legacy));
    }

    public function classTranscripts(Request $request): Response
    {
        $data = $this->check($request, ['exams' => ['required', 'array', 'min:1'], 'exams.*' => ['integer'], 'class' => ['required', 'integer', Rule::exists('classes', 'id')]]);
        $exams = $this->exams($request, $data['exams']);
        if ($exams->count() !== count(array_unique($data['exams']))) {
            return $this->nothing('One of the chosen exams is not an exam of the session you are working in.');
        }

        return $this->legacy($request, 'POST', fn (ExamReportController $reports, Request $legacy) => $reports->ClassTranscripts($legacy));
    }

    private function check(Request $request, array $rules): array
    {
        $validator = validator($request->query(), $rules);
        if ($validator->fails()) {
            abort($this->nothing('Something is missing from the link. Go back and choose the report again.'));
        }

        return $validator->validated();
    }

    /** Active exams of the user's session among $ids. */
    private function exams(Request $request, array $ids)
    {
        return Exam::query()->where('academic_session_id', $request->user()->academic_session)->where('active', 1)->whereIn('id', $ids)->get();
    }

    /** Runs a classic report action with the query string as its form input. */
    private function legacy(Request $request, string $method, callable $action): Response
    {
        $legacy = Request::create($request->url(), $method, $request->query());
        $legacy->setUserResolver($request->getUserResolver());
        $legacy->setLaravelSession($request->session());
        $result = $action(app(ExamReportController::class), $legacy);

        return $result instanceof Response ? $result : response($result);
    }

    private function nothing(string $message): Response
    {
        return response()->view('spa.print-nothing', ['message' => $message], 422);
    }
}
