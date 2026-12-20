<?php

namespace App\Http\Controllers\Spa\Print;

use App\Http\Controllers\Admin\FeeCollectionReportController;
use App\Http\Controllers\Controller;
use App\Model\AcademicSession;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fee collection reports for the new UI (D23): GET links that open in a new tab and run the classic
 * report with the school's print templates, so the figures and layouts stay exactly as before.
 * Months come as YYYY-MM and are passed on as the first day of the month, as the classic form sends them.
 */
class FeeReportPrintController extends Controller
{
    public function receipts(Request $request): Response
    {
        $data = $this->check($request, [
            'start' => ['required', 'date_format:Y-m'],
            'end' => ['required', 'date_format:Y-m'],
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')],
        ]);
        if ($data['end'] < $data['start']) {
            return $this->nothing('The last month is before the first month.');
        }

        return $this->legacy($request, ['start' => "{$data['start']}-01", 'end' => "{$data['end']}-01", 'student_id' => $data['student_id'] ?? null],
            fn (FeeCollectionReportController $reports, Request $legacy) => $reports->FeeReceiptStatment($legacy));
    }

    public function daily(Request $request): Response
    {
        $data = $this->check($request, ['start' => ['required', 'date_format:Y-m-d'], 'end' => ['required', 'date_format:Y-m-d']]);
        if ($data['end'] < $data['start']) {
            return $this->nothing('The last day is before the first day.');
        }

        return $this->legacy($request, $data, fn (FeeCollectionReportController $reports, Request $legacy) => $reports->DailyFeeCollection($legacy));
    }

    public function freeship(Request $request): Response
    {
        return $this->legacy($request, [], fn (FeeCollectionReportController $reports, Request $legacy) => $reports->FreeshipStudents($legacy));
    }

    public function unpaid(Request $request): Response
    {
        $data = $this->check($request, ['class' => ['required', 'integer', Rule::exists('classes', 'id')], 'month' => ['required', 'date_format:Y-m']]);
        $session = AcademicSession::query()->find($request->user()->academic_session);
        $end = Carbon::createFromFormat('Y-m-d', "{$data['month']}-01")->endOfMonth()->toDateString();
        if (! $session || $end > $session->getRawOriginal('end') || $end < $session->getRawOriginal('start')) {
            return $this->nothing('Choose a month inside the session you are working in.');
        }

        return $this->legacy($request, ['class' => $data['class'], 'month' => "{$data['month']}-01"],
            fn (FeeCollectionReportController $reports, Request $legacy) => $reports->UnpaidFeeStatment($legacy));
    }

    public function yearly(Request $request): Response
    {
        $data = $this->check($request, ['class' => ['required', 'integer', Rule::exists('classes', 'id')]]);
        if (! AcademicSession::query()->find($request->user()->academic_session)) {
            return $this->nothing('Choose the session you are working in first.');
        }

        return $this->legacy($request, $data, fn (FeeCollectionReportController $reports, Request $legacy) => $reports->YearlyCollectionStatment($legacy));
    }

    private function check(Request $request, array $rules): array
    {
        $validator = validator($request->query(), $rules);
        if ($validator->fails()) {
            abort($this->nothing('Something is missing from the link. Go back and choose the report again.'));
        }

        return $validator->validated();
    }

    /** Runs a classic report action with $input as its form input. */
    private function legacy(Request $request, array $input, callable $action): Response
    {
        $legacy = Request::create($request->url(), 'POST', array_filter($input, fn ($value) => $value !== null));
        $legacy->setUserResolver($request->getUserResolver());
        $legacy->setLaravelSession($request->session());
        $result = $action(app(FeeCollectionReportController::class), $legacy);

        return $result instanceof Response ? $result : response($result);
    }

    private function nothing(string $message): Response
    {
        return response()->view('spa.print-nothing', ['message' => $message], 422);
    }
}
