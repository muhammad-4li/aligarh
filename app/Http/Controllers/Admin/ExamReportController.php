<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\SubjectResultAttribute;
use Illuminate\Http\Request;
use App\Model\AcademicSessionHistory;
use App\Model\ExamRemark;
use App\Model\Classe;
use App\Model\Exam;
use App\Model\AcademicSession;
use App\Model\Grade;
use App\Model\Subject;
use App\Model\Student;
use App\Model\StudentAttendance;
use App\Helpers\PrintableViewHelper;
use Auth;
use Validator;

class ExamReportController extends Controller
{
    public function Index()
    {
        $data['exams'] = Exam::Active()->CurrentSession()->has('ExamRemarks')->with('AcademicSession')->get();
        $data['classes'] = Classe::select('id', 'name')->get();
        $data['subjects'] = Subject::select('id', 'name', 'class_id')->get();
        return view('admin.exam_report', $data);
    }

    public function FindStudent(Request $request)
    {
        if ($request->ajax()) {
            $students = Student::select('students.id', 'students.gr_no', 'students.name')
                ->where('students.gr_no', 'LIKE', '%' . $request->input('q') . '%')
                ->orwhere('students.name', 'LIKE', '%' . $request->input('q') . '%')
                ->join('academic_session_history', function ($join) {
                    $join->on('students.id', '=', 'academic_session_history.student_id')->where('academic_session_history.academic_session_id', Auth::user()->academic_session);
                })
                ->get();
            foreach ($students as $k => $student) {
                $data[$k]['id'] = $student->id;
                $data[$k]['text'] = $student->gr_no . ' | ' . $student->name;
                /*				$data[$k]['htm1'] = '<span class="text-danger">';
                 $data[$k]['htm2'] = '</span>';*/
            }
            return response(isset($data) ? $data : [0 => ['text' => 'No Data Available']]);
        }
        return abort(404);
    }

    public function GetExamTabulation(Request $request)
    {
        $this->validate($request, [
            'exam' => 'required',
            'class' => 'required',
        ]);

        $data['selected_exam'] = Exam::Active()->CurrentSession()->with('AcademicSession')->findOrFail($request->input('exam'));
        $data['selected_class'] = Classe::findOrFail($request->input('class'));

        $data['grades'] = Grade::all();

        $data['subject_result_attributes'] = SubjectResultAttribute::where([
            'exam_id' => $data['selected_exam']->id,
            'class_id' => $data['selected_class']->id,
        ])
            ->with('Subject')
            ->get();

        $data['transcripts'] = ExamRemark::where([
            'exam_id' => $data['selected_exam']->id,
            'class_id' => $data['selected_class']->id,
        ])
            ->with([
                'Student' => function ($qry) use ($data) {
                    $qry->select('id', 'name', 'gr_no', 'father_name');
                    $qry->with([
                        'StudentAttendance' => function ($qry) use ($data) {
                            $qry->select('id', 'student_id', 'status', 'date');
                            $qry->GetAttendanceForExam($data['selected_exam']);
                        },
                    ]);
                },
            ])
            ->with([
                'StudentResult' => function ($qry) {
                    $qry->with('Subject')->with('SubjectResultAttribute')->orderBy('subject_result_attribute_id');
                },
            ])
            ->get();

        //		dd($data['selected_exam']);

        $data['percentage_decimal_places'] = tenancy()->tenant->system_info['general']['percentage_decimal_places'] ?? config('systemInfo.general.percentage_decimal_places', 2);

        return view(PrintableViewHelper::resolve('exam_tabulation_sheet'), $data);
    }

    public function AwardList(Request $request)
    {
        $this->validate($request, [
            'exam' => 'required',
            'class' => 'required',
            'subject' => 'required',
        ]);

        $data['selected_exam'] = Exam::Active()->CurrentSession()->with('AcademicSession')->findOrFail($request->input('exam'));
        $data['selected_class'] = Classe::findOrFail($request->input('class'));
        $data['selected_subject'] = Subject::findOrFail($request->input('subject'));
        $data['grades'] = Grade::all();

        $data['result_attribute'] = SubjectResultAttribute::where([
            'exam_id' => $request->input('exam'),
            'subject_id' => $request->input('subject'),
            'class_id' => $request->input('class'),
        ])
            ->with([
                'StudentResult' => function ($qry) {
                    $qry->with('Student');
                },
            ])
            ->firstOrFail();

        $data['percentage_decimal_places'] = tenancy()->tenant->system_info['general']['percentage_decimal_places'] ?? config('systemInfo.general.percentage_decimal_places', 2);

        return view(PrintableViewHelper::resolve('exam_award_list'), $data);
    }

    public function AverageResult(Request $request)
    {
        $this->validate($request, [
            'exams' => 'required|array',
            'exams.*' => 'required|exists:App\Model\Exam,id', //check exists in exam table with id
            'class' => 'required',
        ]);
        $data['selected_exams'] = Exam::wherein('id', $request->input('exams'))->CurrentSession()->with('AcademicSession')->orderBy('start_date')->get();

        $data['exam_title'] = $data['selected_exams']->pluck('name')->implode(' / ');

        $data['selected_class'] = Classe::findOrFail($request->input('class'));
        $data['grades'] = Grade::all();

        foreach ($data['selected_exams'] as $key => $value) {
            $data['results'][] = ExamRemark::where([
                'exam_id' => $value->id,
                'class_id' => $data['selected_class']->id,
            ])
                ->with([
                    'Student' => function ($qry) {
                        $qry->select('id', 'name', 'gr_no', 'father_name');
                    },
                ])
                ->with([
                    'StudentResult' => function ($qry) {
                        $qry->with('Subject')->with('SubjectResultAttribute')->orderBy('subject_result_attribute_id');
                    },
                ])
                ->orderBy('student_id')
                ->get();
        }

        $data['percentage_decimal_places'] = tenancy()->tenant->system_info['general']['percentage_decimal_places'] ?? config('systemInfo.general.percentage_decimal_places', 2);

        return view(PrintableViewHelper::resolve('exam_average_result'), $data);
    }

    public function ResultTranscript(Request $request)
    {
        $this->validate($request, [
            'exams' => 'required|array',
            'exams.*' => 'required|exists:App\Model\Exam,id', //check exists in exam table with id
            'student_id' => 'required',
        ]);

        $data['selected_exams'] = Exam::wherein('id', $request->input('exams'))->CurrentSession()->with('AcademicSession')->orderBy('start_date')->get();

        $data['exam_title'] = $data['selected_exams']->pluck('name')->implode(' / ');

        if ($data['selected_exams']->count() == 0) {
            return redirect('exam-reports')->with([
                'toastrmsg' => [
                    'type' => 'error',
                    'title' => __('modules.exam_report_results_title'),
                    'msg' => __('modules.exams_not_found'),
                ],
            ]);
        }

        $data['student'] = Student::findOrFail($request->input('student_id'));

        $data['attendance'] = [];

        // Individual attendance per exam
        foreach ($data['selected_exams'] as $exam) {
            $data['attendance'][$exam->id] = StudentAttendance::select('id', 'student_id', 'status', 'date')
                ->where('student_id', $data['student']->id)
                ->whereBetween('date', [$exam->getRawOriginal('start_date'), $exam->getRawOriginal('end_date')])
                ->get();
        }

        // Total attendance across all selected exams
        $startDate = optional($data['selected_exams']->first())->getRawOriginal('start_date');
        $endDate = optional($data['selected_exams']->sortByDesc('end_date')->first())->getRawOriginal('end_date');

        $data['attendance']['total'] = StudentAttendance::select('id', 'student_id', 'status', 'date')
            ->where('student_id', $data['student']->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->get();

        $AcademicSessionHistory = AcademicSessionHistory::where('student_id', $data['student']->id)->CurrentSession()->with('classe')->first();

        if ($AcademicSessionHistory == null) {
            return redirect('exam-reports')->with([
                'toastrmsg' => [
                    'type' => 'error',
                    'title' => __('modules.exam_report_results_title'),
                    'msg' => __('modules.exams_student_not_found'),
                ],
            ]);
        }

        $data['student_class'] = $AcademicSessionHistory->classe;
        foreach ($data['selected_exams'] as $key => $value) {
            $data['results'][] = ExamRemark::where([
                'exam_id' => $value->id,
                'student_id' => $data['student']->id,
                'class_id' => $data['student_class']->id,
            ])
                ->with([
                    'StudentResult' => function ($qry) {
                        $qry->with('Subject')->with('SubjectResultAttribute');
                    },
                ])
                ->with('Classe')
                ->firstOrFail();
        }

        //$data['selected_class']	=	Classe::findOrFail($request->input('class'));
        if ($data['results'][0] == null) {
            return redirect('exam-reports')->with([
                'toastrmsg' => [
                    'type' => 'warning',
                    'title' => __('modules.exam_report_results_title'),
                    'msg' => __('modules.exams_data_not_found'),
                ],
            ]);
        }
        $data['grades'] = Grade::all();

        $data['percentage_decimal_places'] = tenancy()->tenant->system_info['general']['percentage_decimal_places'] ?? config('systemInfo.general.percentage_decimal_places', 2);

        return view(PrintableViewHelper::resolve('exam_transcript'), $data);
    }

    public function ClassTranscripts(Request $request)
    {
        $this->validate($request, [
            'exams' => 'required|array',
            'exams.*' => 'required|exists:App\Model\Exam,id', //check exists in exam table with id
            'class' => 'required',
        ]);

        $data['selected_exams'] = Exam::wherein('id', $request->input('exams'))->CurrentSession()->with('AcademicSession')->orderBy('start_date')->get();

        $data['exam_title'] = $data['selected_exams']->pluck('name')->implode(' / ');

        if ($data['selected_exams']->count() == 0) {
            return redirect('exam-reports')->with([
                'toastrmsg' => [
                    'type' => 'error',
                    'title' => __('modules.exam_report_results_title'),
                    'msg' => __('modules.exams_not_found'),
                ],
            ]);
        }

        $data['selected_class'] = Classe::findOrFail($request->input('class'));
        $data['grades'] = Grade::all();

        $primaryExam = $data['selected_exams']->first();
        $startDate = $primaryExam->getRawOriginal('start_date');
        $endDate = $data['selected_exams']->sortByDesc('end_date')->first()->getRawOriginal('end_date');

        // Every student who has a remark for the class in the (first selected) primary
        // exam drives the roster, same as GetExamTabulation uses to list a class's students.
        $roster = ExamRemark::where([
            'exam_id' => $primaryExam->id,
            'class_id' => $data['selected_class']->id,
        ])
            ->with([
                'Student' => function ($qry) {
                    $qry->select('id', 'name', 'gr_no', 'father_name');
                },
            ])
            ->orderBy('student_id')
            ->get();

        $data['students'] = [];

        foreach ($roster as $primaryRemark) {
            $student = $primaryRemark->Student;
            if (!$student) {
                continue;
            }

            $entry = [
                'student' => $student,
                'student_class' => $data['selected_class'],
                'attendance' => [],
                'results' => [],
            ];

            foreach ($data['selected_exams'] as $exam) {
                $entry['attendance'][$exam->id] = StudentAttendance::select('id', 'student_id', 'status', 'date')
                    ->where('student_id', $student->id)
                    ->whereBetween('date', [$exam->getRawOriginal('start_date'), $exam->getRawOriginal('end_date')])
                    ->get();

                $entry['results'][] = ExamRemark::where([
                    'exam_id' => $exam->id,
                    'student_id' => $student->id,
                    'class_id' => $data['selected_class']->id,
                ])
                    ->with([
                        'StudentResult' => function ($qry) {
                            $qry->with('Subject')->with('SubjectResultAttribute');
                        },
                    ])
                    ->with('Classe')
                    ->first(); // nullable: a missing exam for this student shouldn't drop the whole page
            }

            $entry['attendance']['total'] = StudentAttendance::select('id', 'student_id', 'status', 'date')
                ->where('student_id', $student->id)
                ->whereBetween('date', [$startDate, $endDate])
                ->get();

            // Student still gets a page even with no result for any selected exam;
            // the view shows a "no result found" notice instead of the subject table.
            $entry['has_result'] = collect($entry['results'])->filter()->isNotEmpty();

            $data['students'][] = $entry;
        }

        $data['percentage_decimal_places'] = tenancy()->tenant->system_info['general']['percentage_decimal_places'] ?? config('systemInfo.general.percentage_decimal_places', 2);

        return view(PrintableViewHelper::resolve('exam_class_transcripts'), $data);
    }

    public function UpdateRank(Request $request)
    {
        if ($request->ajax()) {
            $validator = Validator::make($request->all(), [
                'rank' => 'required',
            ]);

            if ($validator->fails()) {
                return [
                    'type' => 'error',
                    'title' => __('modules.exam_report_student_results_title'),
                    'msg' => __('modules.exams_validation_error'),
                ];
            }
            $ranks = collect($request->input('rank'))->filter(fn($r) => $r != '-');
            foreach ($ranks as $id => $rank) {
                ExamRemark::findOrFail($id)->update(['rank' => $rank]);
        }

        return [
            'type' => 'success',
            'title' => __('modules.exam_report_student_results_title'),
            'msg' => __('modules.exams_update_results_success'),
        ];
    }        return redirect('exam-reports')->with([
            'toastrmsg' => [
                'type' => 'warning',
                'title' => __('modules.exam_report_student_results_title'),
                'msg' => __('modules.exams_validation_error'),
            ],
        ]);
    }
}
