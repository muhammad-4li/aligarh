@extends('admin.layouts.printable')
@section('title', 'Class Transcripts | ')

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
    .student-transcript-page {
        page-break-after: always;
        border: 1px solid black;
        padding: 10px;
        margin: 10px;
    }
</style>
@endsection

@section('content')
<template v-for="(s, idx) in students">
    <div class="container-fluid student-transcript-page" :key="s.student.id">

        <div>
            <img alt="image" :src="tenantLogo" style="position: absolute; top: 20px; left: 22px; height: 8em;">

            <h2 class="text-center">{{ tenancy()->tenant->system_info['general']['title'] }}</h2>
            <h3 class="text-center"><u>@{{ exam_title }} Result @{{ selected_exams[0].academic_session.title }}</u></h3>
        </div>

        <div>
            <hr style="margin-top: 10px; margin-bottom: 5px">
            <table style="width: 100%; margin-bottom: 10px">
                <tbody>
                    <tr>
                        <td><h4>Student Name: <u>@{{ s.student.name }}</u></h4></td>
                        <td><h4>Class: <u>@{{ s.student_class.prifix }}</u></h4></td>
                    </tr>
                    <tr>
                        <td><h4>Father Name: <u>@{{ s.student.father_name }}</u></h4></td>
                        <td><h4>G.R.No: <u>@{{ s.student.gr_no }}</u></h4></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <template v-if="!s.has_result">
            <table style="width:100%">
                <tbody>
                    <tr>
                        <td class="text-center"><h4>No result found for this exam.</h4></td>
                    </tr>
                </tbody>
            </table>
        </template>

        <template v-else>
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th rowspan="2">Subject</th>
                        <th v-for="exam in selected_exams" colspan="3" v-if="selected_exams.length == 2" class="text-center">@{{ exam.name }}</th>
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
                    <template v-for="(result, k) in s.computed_result">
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
                            <th>@{{ s.grand_total.total_marks[index] }}</th>
                            <th>@{{ s.grand_total.total_obtain_marks[index] }}</th>
                            <th>@{{ s.grand_total.pass[index] ? Grade(s.grand_total.total_percentage[index]) : 'F' }}</th>
                        </template>
                        <template v-if="selected_exams.length == 2">
                            <th>@{{ s.grand_total.total_marks[2] }}</th>
                            <th>@{{ s.grand_total.total_obtain_marks[2] }}</th>
                            <th>@{{ s.grand_total.pass[2] ? Grade(s.grand_total.total_percentage[2]) : 'F' }}</th>
                        </template>
                    </tr>

                    <!-- Percentage Row -->
                    <tr>
                        <th>Percentage:</th>
                        <template v-for="(exam, index) in selected_exams">
                            <th colspan="3" v-if="s.grand_total.pass[index]">
                                @{{ !isNaN(s.grand_total.total_percentage[index]) ? s.grand_total.total_percentage[index] + '%' : '-' }}
                            </th>
                            <th colspan="3" v-else>-</th>
                        </template>
                        <template v-if="selected_exams.length == 2">
                            <th colspan="3">@{{ s.grand_total.total_percentage[2] ? s.grand_total.total_percentage[2] + '%' : '-' }}</th>
                        </template>
                    </tr>

                    <!-- Attendance Row -->
                    <tr>
                        <th>Attendance</th>
                        <template v-for="(exam, index) in selected_exams">
                            <th colspan="3">@{{ StudentAttendance(s.attendance[exam.id]) + '/' + s.attendance[exam.id].length }}</th>
                        </template>
                        <template v-if="selected_exams.length == 2">
                            <th colspan="3">@{{ StudentAttendance(s.attendance.total) + '/' + s.attendance.total.length }}</th>
                        </template>
                    </tr>

                    <!-- Result Status Row -->
                    <tr>
                        <th>Result</th>
                        <template v-for="(exam, index) in selected_exams">
                            <template v-if="s.grand_total.pass[index]">
                                <th colspan="3" v-if="Grade(s.grand_total.total_percentage[index]) == '-'">-</th>
                                <th colspan="3" v-else>
                                    <u>Passed</u>, Grade: <u>@{{ Grade(s.grand_total.total_percentage[index]) }}</u>,
                                    Rank: <u class="text-capitalize">@{{ stringifyNumber(s.grand_total.ranks[index]) }} (@{{ s.grand_total.ranks[index] }})</u>
                                </th>
                            </template>
                            <th colspan="3" v-else>Failed</th>
                        </template>
                        <template v-if="selected_exams.length == 2">
                            <th colspan="3" v-if="s.grand_total.pass[2]">
                                Passed, Grade: @{{ Grade(s.grand_total.total_percentage[2]) }}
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
                            Remarks: <u>@{{ s.exam_remarks }}</u>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-center" width="100px">
                            <h3 style="margin-top: 50px">__________________</h3><p><b>Principal Sign</b></p>
                        </td>
                        <td class="text-center" width="100px">
                            <h3 style="margin-top: 50px">__________________</h3><p><b>Teacher's Sign</b></p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </template>
    </div>
</template>
@endsection

@section('script')
<script src="{{ asset('src/js/exam-transcript-calc.js') }}"></script>
@endsection

@section('vue')
<script type="text/javascript">
	var app = new Vue({
		el: '#app',
		data: {
			selected_class: @json($selected_class),
			selected_exams: @json($selected_exams, JSON_NUMERIC_CHECK),
			grades: @json($grades, JSON_NUMERIC_CHECK),
			percentage_decimal_places: {{ (int) ($percentage_decimal_places ?? 2) }},
			exam_title: '{{ $exam_title }}',
			students: @json($students, JSON_NUMERIC_CHECK),
			tenantLogo: '{{ tenancy()->tenant->system_info['general']['logo'] ? route('system-setting.logo') : URL('/img/logo-1.png')}}'
		},
		created: function(){
			// Runs before the initial render, so these per-student fields (absent from the
			// server-rendered payload) are present on first paint without needing Vue reactivity
			// to pick up properties added after mount.
			this.students.forEach((s) => {
				s.exam_remarks = ExamTranscriptCalc.collectRemarks(s.results);

				var computed = ExamTranscriptCalc.computeResult(s.results, this.selected_exams.length, this.grades, this.percentage_decimal_places);
				s.computed_result = computed.computed_result;
				s.grand_total = computed.grand_total;
			});
		},
		mounted: function(){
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
