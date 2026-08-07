@extends('admin.layouts.printable')
@section('title', 'Exam Transcript | ')

@section('head')
<style type="text/css">
    body {
        padding: 0px 10px;
        margin: 0px;
        font-size: 12px;
    }
    .table-bordered th,
    .table-bordered td {
        border: 1px solid black !important;
        padding: 5px;
    }
    .table > tbody > tr > td,
    .table > thead > tr > th,
    .table > tbody > tr > th {
        padding: 5px;
    }
    a[href]:after {
        content: none;
    }
</style>
@endsection

@section('content')
<div class="container-fluid" style="border: 1px solid black; padding: 10px; margin: 10px" >

        <div style="">

            <img alt="image" src="{{ tenancy()->tenant->system_info['general']['logo'] ? route('system-setting.logo') : URL('/img/logo-1.png')}}" style="position: absolute; top: 20px; left: 22px; height: 8em;">
            
            <h2 class="text-center">{{ tenancy()->tenant->system_info['general']['title'] }}</h2>    
            <h3 class="text-center"><u>@{{ exam_title }} Result @{{ selected_exams[0].academic_session.title }}</u></h3>
            {{-- <h4 class="text-center"><u>Session: @{{ selected_exams[0].academic_session.title }}</u></h4> --}}
            {{-- <h4 class="text-center">Transcript for: <u>@{{ student_class.name }}</u></h4> --}}
        </div>
            
        <div>
            <hr style="margin-top: 10px; margin-bottom: 5px">
            <table style="width: 100%; margin-bottom: 10px">
                <tbody>
                    <tr>
                        <td><h4>Student Name: <u>@{{ student.name }}</u></h4></td>
                        <td><h4>Class: <u>@{{ student_class.prifix }}</u></h4></td>
                    </tr>
                    <tr>
                        <td><h4>Father Name: <u>@{{ student.father_name }}</u></h4></td>
                        <td><h4>G.R.No: <u>@{{ student.gr_no }}</u></h4></td>
                        {{-- <td><h4>Attendance: <u>@{{ StudentAttendance(attendance.total) + '/' + attendance.total.length }}</u></h4></td> --}}
                    </tr>
                </tbody>
            </table>
        </div>

        <table class="table table-bordered">
            <thead>
                <tr>
                    <th rowspan="2">Subject</th>
                    <th v-for="exam in selected_exams" colspan="3" v-if="selected_exams.length == 2" class="text-center">@{{ exam.name }}</th> {{-- this line also show  when we have more than one selected_exams --}}
                    <th v-if="selected_exams.length == 2" colspan="3" class="text-center">Aggregate Result</th>
                </tr>
                <tr>
                    <template v-for="exam in selected_exams">
                        <th>Max Marks</th>
                        <th>Obtain Marks</th>
                        <th>Grade</th>
                    </template>
                    <template v-if="selected_exams.length == 2">
                        <th>Max Marks</th>
                        <th>Obtain Marks</th>
                        <th>Grade</th>
                    </template>
                </tr>
            </thead>
            <tbody>
                <template v-for="(result, k) in computed_result">
                    <tr>
                        <td>@{{ result.subject_name }}</td>
                        <template v-for="(exam, index) in selected_exams">
                            <td>@{{ result.total_marks[index] }}</td>
                            <td>@{{ result.total_obtain_marks[index] }}</td>
                            <td>@{{ result.grade[index] }}</td>
                        </template>
                        <template v-if="selected_exams.length == 2">
                            <td>@{{ result.total_marks_sum }}</td>
                            <td>@{{ result.total_obtain_marks_sum }}</td>
                            <td>@{{ result.grade_sum }}</td>
                        </template>
                    </tr>
                </template>

                <!-- Grand Total -->
                <tr>
                    <th>Grand Total:</th>
                    <template v-for="(exam, index) in selected_exams">
                        <th>@{{ grand_total.total_marks[index] }}</th>
                        <th>@{{ Number((grand_total.total_obtain_marks[index]).toFixed(1)) }}</th>
                        <th>@{{ grand_total.pass[index] ? Grade(grand_total.total_percentage[index]) : 'F' }}</th>
                    </template>
                    <template v-if="selected_exams.length == 2">
                        <th>@{{ grand_total.total_marks[2] }}</th>
                        <th>@{{ Number((grand_total.total_obtain_marks[2]).toFixed(1)) }}</th>
                        <th>@{{ grand_total.pass[2] ? Grade(grand_total.total_percentage[2]) : 'F' }}</th>
                    </template>
                </tr>

                <!-- Percentage Row -->
                <tr>
                    <th>Percentage:</th>
                    <template v-for="(exam, index) in selected_exams">
                        <th colspan="3" v-if="grand_total.pass[index]">
                            @{{ !isNaN(grand_total.total_percentage[index]) ? grand_total.total_percentage[index] + '%' : '-' }}
                        </th>
                        <th colspan="3" v-else>-</th>
                    </template>
                    <template v-if="selected_exams.length == 2">
                        <th colspan="3">@{{ grand_total.total_percentage[2] ? grand_total.total_percentage[2] + '%' : '-' }}</th>
                    </template>
                </tr>

                <!-- Attendance Row -->
                <tr>
                    <th>Attendance</th>
                    <template v-for="(exam, index) in selected_exams">
                        <th colspan="3">@{{ StudentAttendance(attendance[exam.id]) + '/' + attendance[exam.id].length }}</th>
                    </template>
                    <template v-if="selected_exams.length == 2">
                        <th colspan="3">@{{ StudentAttendance(attendance.total) + '/' + attendance.total.length }}</th>
                    </template>
                </tr>

                <!-- Result Status Row -->
                <tr>
                    <th>Result</th>
                    <template v-for="(exam, index) in selected_exams">
                        <template v-if="grand_total.pass[index]">
                            <th colspan="3" v-if="Grade(grand_total.total_percentage[index]) == '-'">-</th>
                            <th colspan="3" v-else>
                                <u>Passed</u>, Grade: <u>@{{ Grade(grand_total.total_percentage[index]) }}</u>, 
                                <template v-if="grand_total.ranks[index] <= 4">
                                    Rank: <u class="text-capitalize">@{{ stringifyNumber(grand_total.ranks[index]) }} (@{{ grand_total.ranks[index] }})</u>
                                </template>
                                {{-- Attendance: <u>@{{ StudentAttendance(attendance.total) + '/' + attendance.total.length }}</u> --}}
                            </th>
                        </template>
                        <th colspan="3" v-else>Failed</th>
                    </template>
                    <template v-if="selected_exams.length == 2">
                        <th colspan="3" v-if="grand_total.pass[2]">
                            Passed, Grade: @{{ Grade(grand_total.total_percentage[2]) }}
                        </th>
                        <th colspan="3" v-else>Failed</th>
                    </template>
                </tr>
            </tbody>
        </table>

        <table style="width:100%">
            <tbody>
                <tr>
                    <td colspan="2">
                        Remarks: <u>@{{ exam_remarks }}</u>
                    </td>
                </tr>
                <tr>
                    <td class="text-center" width="100px">
                        <h3 style="margin-top: 50px">__________________</h3><p><b>Sub-Incharge Sign</b></p>
                    </td>
                    <td class="text-center" width="100px">
                        <h3 style="margin-top: 50px">__________________</h3><p><b>Teacher's Sign</b></p>
                    </td>
                </tr>
            </tbody>
        </table>
        <table style="width: 100%">
            <tbody>
                <tr>
                    <td class="text-center" width="100px">
                        <p style="margin-top: 50px">__________________</p><p><b>Director Sign</b></p>
                    </td>
                    <td class="text-center" width="100px">
                        <p style="margin-top: 50px">__________________</p><p><b>Principal Sign</b></p>
                    </td>
                    <td class="text-center" width="100px">
                        <p style="margin-top: 50px">__________________</p><p><b>Incharg Sign</b></p>
                    </td>
                </tr>
            </tbody>
        <table>
    {{-- </div> --}}
</div>
@endsection

@section('script')
<script src="{{ asset('src/js/exam-transcript-calc.js') }}"></script>
@endsection

@section('vue')
<script type="text/javascript">
	var app = new Vue({
		el: '#app',
		data: {
			student: @json($student, JSON_NUMERIC_CHECK),
			attendance: @json($attendance, JSON_NUMERIC_CHECK),
			selected_exams: @json($selected_exams, JSON_NUMERIC_CHECK),
			results: @json($results, JSON_NUMERIC_CHECK),
			grades: @json($grades, JSON_NUMERIC_CHECK),
			percentage_decimal_places: {{ (int) ($percentage_decimal_places ?? 2) }},
			exam_title: '{{ $exam_title }}',
			student_class: @json($student_class),
			exam_remarks: '',
			computed_result: [],
			grand_total: {
				total_marks: [0, 0, 0],
				total_obtain_marks: [0, 0, 0],
				total_percentage: [0, 0, 0],
				ranks: ['-', '-', '-'],
				pass: [true, true, true],
			},
            tenantLogo: '{{ tenancy()->tenant->system_info['general']['logo'] ? route('system-setting.logo') : URL('/img/logo-1.png')}}'
		},
		mounted: function(){
			this.exam_remarks = ExamTranscriptCalc.collectRemarks(this.results);

			var computed = ExamTranscriptCalc.computeResult(this.results, this.selected_exams.length, this.grades, this.percentage_decimal_places);
			this.computed_result = computed.computed_result;
			this.grand_total = computed.grand_total;

			window.print();
		},
		methods: {
			Grade(percentage) {
				return ExamTranscriptCalc.Grade(this.grades, percentage);
			},
			stringifyNumber(n) {
				return ExamTranscriptCalc.stringifyNumber(n);
			},
			StudentAttendance(attendance) {
				return ExamTranscriptCalc.studentAttendanceCount(attendance);
			},
		}
	});
</script>
@endsection

