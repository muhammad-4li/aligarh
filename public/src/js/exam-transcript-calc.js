// Shared exam-transcript computation logic used by both the single-student
// transcript view and the class-wise bulk transcript view, so the two blade
// files don't duplicate grade/percentage/rank calculations.
window.ExamTranscriptCalc = (function () {
    var SPECIAL = ['zeroth', 'first', 'second', 'third', 'fourth', 'fifth', 'sixth', 'seventh', 'eighth', 'ninth', 'tenth', 'eleventh', 'twelvth', 'thirteenth', 'fourteenth'];
    var DECA = ['twent', 'thirt', 'fourt', 'fift', 'sixt', 'sevent', 'eight', 'ninet'];

    function Grade(grades, percentage) {
        var grad = '-';
        (grades || []).forEach(function (grade) {
            if (Number(grade.from_percent) <= percentage && percentage <= Number(grade.to_percent)) {
                grad = grade.prifix;
            }
        });
        return grad;
    }

    function stringifyNumber(n) {
        if (typeof n !== 'number' || n < 0 || isNaN(n)) return '-';
        if (n < 20) return SPECIAL[n];

        var tens = Math.floor(n / 10) - 2;
        var units = n % 10;

        if (tens < 0 || tens >= DECA.length || units < 0 || units >= SPECIAL.length) return '-';

        return units === 0 ? DECA[tens] + 'ieth' : DECA[tens] + 'y-' + SPECIAL[units];
    }

    function studentAttendanceCount(attendance) {
        return (attendance || []).filter(function (a) { return a.status; }).length;
    }

    function collectRemarks(results) {
        var remarks = '';
        (results || []).forEach(function (result) {
            if (result && result.remarks) remarks += result.remarks + ', ';
        });
        return remarks;
    }

    // Computes per-subject rows + grand totals for ONE student across the 1-2 selected exams.
    // `results` is an array (one entry per selected exam) of ExamRemark objects with nested
    // student_result, matching the shape ResultTranscript/ClassTranscripts controllers return.
    function computeResult(results, selectedExamsLength, grades, percentageDecimalPlaces) {
        var decimals = percentageDecimalPlaces != null ? percentageDecimalPlaces : 2;

        var grand_total = {
            total_marks: [0, 0, 0],
            total_obtain_marks: [0, 0, 0],
            total_percentage: [0, 0, 0],
            ranks: ['-', '-', '-'],
            pass: [true, true, true],
        };

        for (var i = 0; i < results.length; i++) {
            if (results[i] && results[i].rank) grand_total.ranks[i] = results[i].rank;
        }

        var baseIndex = (results[0] && results[0].student_result ? results[0].student_result.length : 0) >=
            (results[1] && results[1].student_result ? results[1].student_result.length : 0) ? 0 : 1;
        var otherIndex = 1 - baseIndex;

        var computed_result = [];

        if (results[baseIndex]) {
            results[baseIndex].student_result.forEach(function (res) {
                var entry = {
                    subject_name: res.subject.name,
                    total_marks: [],
                    total_obtain_marks: [],
                    grade: [],
                    total_marks_sum: 0,
                    total_obtain_marks_sum: 0,
                    grade_sum: '-',
                };

                entry.total_marks[baseIndex] = res.subject_result_attribute.total_marks;
                entry.total_obtain_marks[baseIndex] = res.total_obtain_marks;
                entry.grade[baseIndex] = Grade(grades, (res.total_obtain_marks / res.subject_result_attribute.total_marks) * 100);
                if (entry.grade[baseIndex].toLowerCase() === 'f') grand_total.pass[baseIndex] = false;

                grand_total.total_marks[baseIndex] += entry.total_marks[baseIndex];
                grand_total.total_obtain_marks[baseIndex] += entry.total_obtain_marks[baseIndex];

                entry.total_marks[otherIndex] = 0;
                entry.total_obtain_marks[otherIndex] = 0;
                entry.grade[otherIndex] = '-';

                if (results[otherIndex]) {
                    var res2 = results[otherIndex].student_result.find(function (r) { return r.subject_id === res.subject_id; });
                    if (res2) {
                        entry.total_marks[otherIndex] = res2.subject_result_attribute.total_marks;
                        entry.total_obtain_marks[otherIndex] = res2.total_obtain_marks;
                        entry.grade[otherIndex] = Grade(grades, (res2.total_obtain_marks / res2.subject_result_attribute.total_marks) * 100);
                        if (entry.grade[otherIndex].toLowerCase() === 'f') grand_total.pass[otherIndex] = false;

                        grand_total.total_marks[otherIndex] += entry.total_marks[otherIndex];
                        grand_total.total_obtain_marks[otherIndex] += entry.total_obtain_marks[otherIndex];
                    }
                }

                if (selectedExamsLength == 2) {
                    entry.total_marks_sum = entry.total_marks[0] + entry.total_marks[1];
                    entry.total_obtain_marks_sum = entry.total_obtain_marks[0] + entry.total_obtain_marks[1];
                    var percent = (entry.total_obtain_marks_sum / entry.total_marks_sum) * 100;
                    entry.grade_sum = Grade(grades, percent);
                    if (entry.grade_sum.toLowerCase() === 'f') grand_total.pass[2] = false;
                }

                computed_result.push(entry);
            });
        }

        for (var idx = 0; idx < selectedExamsLength; idx++) {
            grand_total.total_percentage[idx] = grand_total.total_marks[idx] === 0 ? 0 :
                parseFloat(((grand_total.total_obtain_marks[idx] / grand_total.total_marks[idx]) * 100).toFixed(decimals));
        }

        if (selectedExamsLength == 2) {
            grand_total.total_marks[2] = grand_total.total_marks[0] + grand_total.total_marks[1];
            grand_total.total_obtain_marks[2] = grand_total.total_obtain_marks[0] + grand_total.total_obtain_marks[1];
            grand_total.total_percentage[2] = parseFloat(((grand_total.total_obtain_marks[2] / grand_total.total_marks[2]) * 100).toFixed(decimals));
        }

        return { computed_result: computed_result, grand_total: grand_total };
    }

    return {
        Grade: Grade,
        stringifyNumber: stringifyNumber,
        studentAttendanceCount: studentAttendanceCount,
        collectRemarks: collectRemarks,
        computeResult: computeResult,
    };
})();
