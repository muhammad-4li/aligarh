<?php

use App\Http\Controllers\Spa\Print\ExamPrintController;
use App\Http\Controllers\Spa\Print\FeePrintController;
use App\Http\Controllers\Spa\Print\FeeReportPrintController;
use App\Http\Controllers\Spa\Print\ReportPrintController;
use App\Http\Controllers\Spa\V1\Fees\CollectionController;
use App\Http\Controllers\Spa\V1\Fees\FeeScenarioController;
use App\Http\Controllers\Spa\V1\Admin\RoleController;
use App\Http\Controllers\Spa\V1\Admin\SettingsController;
use App\Http\Controllers\Spa\V1\Admin\LoginAsController;
use App\Http\Controllers\Spa\V1\Admin\UserController;
use App\Http\Controllers\Spa\V1\Communication\MessageController;
use App\Http\Controllers\Spa\V1\Communication\MessageLogController;
use App\Http\Controllers\Spa\V1\Communication\NoticeController;
use App\Http\Controllers\Spa\V1\Communication\NotificationController;
use App\Http\Controllers\Spa\V1\Finance\ExpenseController;
use App\Http\Controllers\Spa\V1\Finance\ItemController;
use App\Http\Controllers\Spa\V1\Finance\VendorController;
use App\Http\Controllers\Spa\V1\Finance\VoucherController;
use App\Http\Controllers\Spa\V1\Library\BookController;
use App\Http\Controllers\Spa\V1\Performance\PerformanceSettingsController;
use App\Http\Controllers\Spa\V1\Performance\StaffAppraisalController;
use App\Http\Controllers\Spa\V1\Performance\StaffReportController;
use App\Http\Controllers\Spa\V1\Performance\StudentReportController;
use App\Http\Controllers\Spa\V1\Performance\StudentReviewController;
use App\Http\Controllers\Spa\V1\Reports\SeatsController;
use App\Http\Controllers\Spa\V1\Students\PromotionController;
use App\Http\Controllers\Spa\V1\Fees\InvoiceController;
use App\Http\Controllers\Spa\V1\Fees\InvoiceEditController;
use App\Http\Controllers\Spa\V1\Fees\NewInvoiceController;
use App\Http\Controllers\Spa\V1\Fees\StudentFeeController;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Controllers\Spa\V1\Academics\AcademicSessionController;
use App\Http\Controllers\Spa\V1\Academics\ClassController;
use App\Http\Controllers\Spa\V1\Academics\GradeController;
use App\Http\Controllers\Spa\V1\Academics\SectionController;
use App\Http\Controllers\Spa\V1\Academics\SubjectController;
use App\Http\Controllers\Spa\V1\Attendance\EmployeeAttendanceController;
use App\Http\Controllers\Spa\V1\Attendance\LeaveController;
use App\Http\Controllers\Spa\V1\Attendance\StudentAttendanceController;
use App\Http\Controllers\Spa\V1\Attendance\TeacherAttendanceController;
use App\Http\Controllers\Spa\V1\AuthController;
use App\Http\Controllers\Spa\V1\DashboardController;
use App\Http\Controllers\Spa\V1\Enquiries\EnquiryController;
use App\Http\Controllers\Spa\V1\Exams\ExamController;
use App\Http\Controllers\Spa\V1\Exams\ClassMarksController;
use App\Http\Controllers\Spa\V1\Exams\MarksController;
use App\Http\Controllers\Spa\V1\Exams\QuizController;
use App\Http\Controllers\Spa\V1\Guardians\GuardianController;
use App\Http\Controllers\Spa\V1\ImportController;
use App\Http\Controllers\Spa\V1\LookupController;
use App\Http\Controllers\Spa\V1\Students\CertificateController;
use App\Http\Controllers\Spa\V1\Students\ClassSheetController;
use App\Http\Controllers\Spa\V1\Students\ParentInterviewController;
use App\Http\Controllers\Spa\V1\Students\StudentController;
use App\Http\Controllers\Spa\V1\Timetable\TimetableController;
use App\Http\Controllers\Spa\V1\MeController;
use App\Http\Controllers\Spa\V1\Staff\EmployeeController;
use App\Http\Controllers\Spa\V1\Staff\TeacherController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| New single-page app (SPA)
|--------------------------------------------------------------------------
| Loaded for every school with the "web" middleware (session + CSRF), so the SPA on
| /app uses the same login cookie as the legacy screens.
|
| API routes are named "spa.*" and check permissions with the legacy names:
|     ->middleware('permission.route:students.index')
*/

Route::get('app/{any?}', SpaController::class)->where('any', '.*')->name('spa');

// Printable documents opened from the SPA in a new tab (D23). They reuse the school's print templates.
Route::prefix('print')->name('print.')->middleware(['auth', 'auth.active'])->group(function () {
    Route::get('exams/tabulation-sheet', [ExamPrintController::class, 'tabulation'])
        ->middleware('permission.route:exam-reports.tabulation.sheet')->name('exams.tabulation');
    Route::get('exams/award-list', [ExamPrintController::class, 'awardList'])
        ->middleware('permission.route:exam-reports.award.list')->name('exams.award-list');
    Route::get('exams/average-result', [ExamPrintController::class, 'averageResult'])
        ->middleware('permission.route:exam-reports.average.result')->name('exams.average-result');
    Route::get('exams/transcript', [ExamPrintController::class, 'transcript'])
        ->middleware('permission.route:exam-reports.result.transcript')->name('exams.transcript');
    Route::get('exams/class-transcripts', [ExamPrintController::class, 'classTranscripts'])
        ->middleware('permission.route:exam-reports.class.transcripts')->name('exams.class-transcripts');
    Route::get('fees/chalan/{id}', [FeePrintController::class, 'chalan'])->whereNumber('id')
        ->middleware('permission.route:fee.chalan.print')->name('fees.chalan');
    Route::get('fees/invoice/{id}', [FeePrintController::class, 'invoice'])->whereNumber('id')
        ->middleware('permission.route:fee.invoice.print')->name('fees.invoice');
    Route::get('fees/invoices', [FeePrintController::class, 'invoices'])
        ->middleware('permission.route:fee.bulk.print.invoice')->name('fees.invoices');
    Route::get('fees/family-chalan/{guardian}', [FeePrintController::class, 'familyChalan'])->whereNumber('guardian')
        ->middleware('permission.route:fee.group.chalan.print')->name('fees.family-chalan');
    Route::get('system-invoices', [ReportPrintController::class, 'systemInvoices'])->middleware('permission.route:system-setting.print.invoice.history')->name('system-invoices');
    Route::get('seats-report', [ReportPrintController::class, 'seats'])->middleware('permission.route:seatsreport')->name('seats');
    Route::get('fees/reports/receipts', [FeeReportPrintController::class, 'receipts'])
        ->middleware('permission.route:fee-collection-reports.fee.receipts.statment')->name('fees.reports.receipts');
    Route::get('fees/reports/daily', [FeeReportPrintController::class, 'daily'])
        ->middleware('permission.route:fee-collection-reports.daily.fee.collection')->name('fees.reports.daily');
    Route::get('fees/reports/freeship', [FeeReportPrintController::class, 'freeship'])
        ->middleware('permission.route:fee-collection-reports.free.ship.students')->name('fees.reports.freeship');
    Route::get('fees/reports/unpaid', [FeeReportPrintController::class, 'unpaid'])
        ->middleware('permission.route:fee-collection-reports.unpaid.fee.statment')->name('fees.reports.unpaid');
    Route::get('fees/reports/yearly', [FeeReportPrintController::class, 'yearly'])
        ->middleware('permission.route:fee-collection-reports.yearly.collection.statment')->name('fees.reports.yearly');
});

Route::prefix('spa-api/v1')->name('spa.')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:spa-login')->name('auth.login');
    Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:6,1')->name('auth.forgot-password');
    Route::post('auth/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:6,1')->name('auth.reset-password');

    Route::middleware(['auth', 'auth.active'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        Route::get('me', [MeController::class, 'show'])->name('me.show');
        Route::get('me/photo', [MeController::class, 'photo'])->name('me.photo');
        // Back from "log in as" (D36): allowed only while the session remembers the original user.
        Route::post('me/back', [LoginAsController::class, 'back'])->name('me.back');
        // Same permissions as the legacy user settings screen.
        Route::put('me/academic-session', [MeController::class, 'updateAcademicSession'])
            ->middleware('permission.route:user-settings.change.session')->name('me.academic-session');
        Route::put('me/password', [MeController::class, 'updatePassword'])
            ->middleware('permission.route:user-settings.password.update')->name('me.password');

        // Module routes, added part by part in Phase 6.
        Route::get('dashboard', [DashboardController::class, 'show'])
            ->middleware('permission.route:dashboard')->name('dashboard.show');

        Route::get('lookups/classes', [LookupController::class, 'classes'])->name('lookups.classes');
        // The classic student form loads the same list for every signed-in user (students.guardians.list).
        // Like teacher.find in the classic screens, open to every signed-in user.
        Route::get('lookups/teachers', [LookupController::class, 'teachers'])->name('lookups.teachers');
        Route::get('lookups/guardians', [LookupController::class, 'guardians'])->name('lookups.guardians');
        Route::get('lookups/students', [LookupController::class, 'students'])->name('lookups.students');
        Route::get('lookups/employees', [LookupController::class, 'employees'])->name('lookups.employees');
        Route::get('lookups/exams', [LookupController::class, 'exams'])->name('lookups.exams');
        Route::get('lookups/subjects', [LookupController::class, 'subjects'])->name('lookups.subjects');

        Route::get('students', [StudentController::class, 'index'])
            ->middleware('permission.route:students.index')->name('students.index');
        Route::get('students/admission-info', [StudentController::class, 'admissionInfo'])
            ->middleware('permission.route:students.add,students.create.visitor')->name('students.admission-info');
        // Admitting from an enquiry has its own permission in the classic screens.
        Route::post('students', [StudentController::class, 'store'])
            ->middleware('permission.route:students.add,students.create.visitor')->name('students.store');
        Route::put('students/{student}', [StudentController::class, 'update'])
            ->middleware('permission.route:students.edit')->name('students.update');
        Route::post('students/{student}/photo', [StudentController::class, 'uploadPhoto'])
            ->middleware('permission.route:students.edit,students.add,students.create.visitor')->name('students.photo.upload');
        Route::delete('students/{student}/photo', [StudentController::class, 'removePhoto'])
            ->middleware('permission.route:students.edit')->name('students.photo.remove');
        Route::get('students/{student}/photo', [StudentController::class, 'photo'])
            ->middleware('permission.route:students.index')->name('students.photo');
        Route::get('students/{student}', [StudentController::class, 'show'])
            ->middleware('permission.route:students.profile')->name('students.show');
        Route::post('students/{student}/leave', [StudentController::class, 'leave'])
            ->middleware('permission.route:students.leave')->name('students.leave');
        Route::get('students/{student}/invoices', [StudentController::class, 'invoices'])
            ->middleware('permission.route:fee.index')->name('students.invoices');
        Route::get('students/{student}/id-card', [StudentController::class, 'idCard'])
            ->middleware('permission.route:students.card')->name('students.id-card');
        Route::get('students/{student}/interview', [ParentInterviewController::class, 'show'])
            ->middleware('permission.route:students.interview.get')->name('students.interview.show');
        Route::put('students/{student}/interview', [ParentInterviewController::class, 'update'])
            ->middleware('permission.route:students.interview.update.create')->name('students.interview.update');
        Route::get('students/{student}/certificate-templates', [CertificateController::class, 'templates'])
            ->middleware('permission.route:students.certificate.create')->name('students.certificates.templates');
        Route::post('students/{student}/certificates', [CertificateController::class, 'store'])
            ->middleware('permission.route:students.certificate.create')->name('students.certificates.store');
        Route::get('certificates/{certificate}', [CertificateController::class, 'show'])
            ->middleware('permission.route:students.certificate.get')->name('certificates.show');
        Route::put('certificates/{certificate}', [CertificateController::class, 'update'])
            ->middleware('permission.route:students.certificate.create')->name('certificates.update');

        Route::get('guardians', [GuardianController::class, 'index'])
            ->middleware('permission.route:guardian.index')->name('guardians.index');
        Route::post('guardians', [GuardianController::class, 'store'])
            ->middleware('permission.route:guardian.add')->name('guardians.store');
        Route::get('guardians/{guardian}', [GuardianController::class, 'show'])
            ->middleware('permission.route:guardian.profile')->name('guardians.show');
        Route::put('guardians/{guardian}', [GuardianController::class, 'update'])
            ->middleware('permission.route:guardian.edit')->name('guardians.update');
        Route::get('guardians/{guardian}/invoices', [GuardianController::class, 'invoices'])
            ->middleware('permission.route:fee.index')->name('guardians.invoices');

        Route::get('enquiries', [EnquiryController::class, 'index'])
            ->middleware('permission.route:visitors.index')->name('enquiries.index');
        Route::post('enquiries', [EnquiryController::class, 'store'])
            ->middleware('permission.route:visitors.create')->name('enquiries.store');
        Route::get('enquiries/{enquiry}', [EnquiryController::class, 'show'])
            ->middleware('permission.route:visitors.profile,students.create.visitor')->name('enquiries.show');
        Route::put('enquiries/{enquiry}', [EnquiryController::class, 'update'])
            ->middleware('permission.route:visitors.edit')->name('enquiries.update');
        Route::delete('enquiries/{enquiry}', [EnquiryController::class, 'destroy'])
            ->middleware('permission.route:visitors.delete')->name('enquiries.destroy');

        Route::get('classes', [ClassController::class, 'index'])
            ->middleware('permission.route:manage-classes.index,manage-sections.index')->name('classes.index');
        Route::post('classes', [ClassController::class, 'store'])
            ->middleware('permission.route:manage-classes.add')->name('classes.store');
        Route::put('classes/{class}', [ClassController::class, 'update'])
            ->middleware('permission.route:manage-classes.edit')->name('classes.update');
        Route::post('sections', [SectionController::class, 'store'])
            ->middleware('permission.route:manage-sections.add')->name('sections.store');
        Route::put('sections/{section}', [SectionController::class, 'update'])
            ->middleware('permission.route:manage-sections.edit')->name('sections.update');
        Route::get('subjects', [SubjectController::class, 'index'])
            ->middleware('permission.route:manage-subjects.index')->name('subjects.index');
        Route::post('subjects', [SubjectController::class, 'store'])
            ->middleware('permission.route:manage-subjects.add')->name('subjects.store');
        Route::post('subjects/copy', [SubjectController::class, 'copy'])
            ->middleware('permission.route:manage-subjects.add')->name('subjects.copy');
        Route::put('subjects/{subject}', [SubjectController::class, 'update'])
            ->middleware('permission.route:manage-subjects.edit')->name('subjects.update');
        Route::get('grades', [GradeController::class, 'index'])
            ->middleware('permission.route:exam-grades.index')->name('grades.index');
        Route::put('grades', [GradeController::class, 'update'])
            ->middleware('permission.route:exam-grades.update')->name('grades.update');
        // Developers only, as in the classic screens.
        Route::get('academic-sessions', [AcademicSessionController::class, 'index'])
            ->middleware('role:Developer')->name('academic-sessions.index');
        Route::post('academic-sessions', [AcademicSessionController::class, 'store'])
            ->middleware('role:Developer')->name('academic-sessions.store');

        Route::get('teachers', [TeacherController::class, 'index'])
            ->middleware('permission.route:teacher.index')->name('teachers.index');
        Route::post('teachers', [TeacherController::class, 'store'])
            ->middleware('permission.route:teacher.add')->name('teachers.store');
        Route::get('teachers/{id}', [TeacherController::class, 'show'])->whereNumber('id')
            ->middleware('permission.route:teacher.profile')->name('teachers.show');
        Route::put('teachers/{id}', [TeacherController::class, 'update'])->whereNumber('id')
            ->middleware('permission.route:teacher.edit')->name('teachers.update');
        Route::get('teachers/{id}/photo', [TeacherController::class, 'photo'])->whereNumber('id')
            ->middleware('permission.route:teacher.index')->name('teachers.photo');
        Route::post('teachers/{id}/photo', [TeacherController::class, 'uploadPhoto'])->whereNumber('id')
            ->middleware('permission.route:teacher.edit,teacher.add')->name('teachers.photo.upload');
        Route::delete('teachers/{id}/photo', [TeacherController::class, 'removePhoto'])->whereNumber('id')
            ->middleware('permission.route:teacher.edit')->name('teachers.photo.remove');

        Route::get('employees', [EmployeeController::class, 'index'])
            ->middleware('permission.route:employee.index')->name('employees.index');
        Route::post('employees', [EmployeeController::class, 'store'])
            ->middleware('permission.route:employee.add')->name('employees.store');
        Route::get('employees/{id}', [EmployeeController::class, 'show'])->whereNumber('id')
            ->middleware('permission.route:employee.profile')->name('employees.show');
        Route::put('employees/{id}', [EmployeeController::class, 'update'])->whereNumber('id')
            ->middleware('permission.route:employee.edit')->name('employees.update');
        Route::get('employees/{id}/photo', [EmployeeController::class, 'photo'])->whereNumber('id')
            ->middleware('permission.route:employee.index')->name('employees.photo');
        Route::post('employees/{id}/photo', [EmployeeController::class, 'uploadPhoto'])->whereNumber('id')
            ->middleware('permission.route:employee.edit,employee.add')->name('employees.photo.upload');
        Route::delete('employees/{id}/photo', [EmployeeController::class, 'removePhoto'])->whereNumber('id')
            ->middleware('permission.route:employee.edit')->name('employees.photo.remove');

        // Attendance and leave (6.6). Same permissions as the classic screens.
        Route::get('attendance/students', [StudentAttendanceController::class, 'sheet'])
            ->middleware('permission.route:student-attendance.make')->name('attendance.students.sheet');
        Route::put('attendance/students', [StudentAttendanceController::class, 'save'])
            ->middleware('permission.route:student-attendance.make')->name('attendance.students.save');
        Route::get('attendance/students/report', [StudentAttendanceController::class, 'report'])
            ->middleware('permission.route:student-attendance.report')->name('attendance.students.report');
        Route::get('attendance/teachers', [TeacherAttendanceController::class, 'sheet'])
            ->middleware('permission.route:teacher-attendance.make')->name('attendance.teachers.sheet');
        Route::put('attendance/teachers', [TeacherAttendanceController::class, 'save'])
            ->middleware('permission.route:teacher-attendance.make')->name('attendance.teachers.save');
        Route::get('attendance/teachers/report', [TeacherAttendanceController::class, 'report'])
            ->middleware('permission.route:teacher-attendance.report')->name('attendance.teachers.report');
        Route::get('attendance/employees', [EmployeeAttendanceController::class, 'sheet'])
            ->middleware('permission.route:employee-attendance.make')->name('attendance.employees.sheet');
        Route::put('attendance/employees', [EmployeeAttendanceController::class, 'save'])
            ->middleware('permission.route:employee-attendance.make')->name('attendance.employees.save');
        Route::get('attendance/employees/report', [EmployeeAttendanceController::class, 'report'])
            ->middleware('permission.route:employee-attendance.report')->name('attendance.employees.report');
        Route::get('attendance/leaves', [LeaveController::class, 'index'])
            ->middleware('permission.route:attendance-leave.index')->name('attendance.leaves.index');
        Route::post('attendance/leaves', [LeaveController::class, 'store'])
            ->middleware('permission.route:attendance-leave.make')->name('attendance.leaves.store');
        Route::put('attendance/leaves/{id}', [LeaveController::class, 'update'])->whereNumber('id')
            ->middleware('permission.route:attendance-leave.edit')->name('attendance.leaves.update');
        Route::delete('attendance/leaves/{id}', [LeaveController::class, 'destroy'])->whereNumber('id')
            ->middleware('permission.route:attendance-leave.delete')->name('attendance.leaves.destroy');

        // Timetable (6.7). Same permissions as the classic "routines" screen.
        Route::get('timetable', [TimetableController::class, 'show'])
            ->middleware('permission.route:routines.index')->name('timetable.show');
        Route::get('timetable/teachers/{id}', [TimetableController::class, 'teacher'])->whereNumber('id')
            ->middleware('permission.route:routines.index')->name('timetable.teacher');
        Route::post('timetable/copy', [TimetableController::class, 'copy'])
            ->middleware('permission.route:routines.add')->name('timetable.copy');
        Route::post('timetable/periods', [TimetableController::class, 'store'])
            ->middleware('permission.route:routines.add')->name('timetable.periods.store');
        Route::put('timetable/periods/{id}', [TimetableController::class, 'update'])->whereNumber('id')
            ->middleware('permission.route:routines.edit')->name('timetable.periods.update');
        Route::delete('timetable/periods/{id}', [TimetableController::class, 'destroy'])->whereNumber('id')
            ->middleware('permission.route:routines.delete')->name('timetable.periods.destroy');

        // Exams (6.8). Same permissions as the classic screens.
        Route::get('exams', [ExamController::class, 'index'])
            ->middleware('permission.route:exam.index')->name('exams.index');
        Route::post('exams', [ExamController::class, 'store'])
            ->middleware('permission.route:exam.add')->name('exams.store');
        Route::put('exams/{id}', [ExamController::class, 'update'])->whereNumber('id')
            ->middleware('permission.route:exam.edit')->name('exams.update');
        Route::get('exams/{exam}/marks', [MarksController::class, 'overview'])->whereNumber('exam')
            ->middleware('permission.route:manage-result.index')->name('exams.marks.overview');
        // Marks: those who could enter marks on either classic screen (one subject, or bulk).
        Route::get('exams/{exam}/marks/{subject}', [MarksController::class, 'show'])->whereNumber(['exam', 'subject'])
            ->middleware('permission.route:manage-result.make,manage-result.bulk.store')->name('exams.marks.show');
        Route::put('exams/{exam}/marks/{subject}', [MarksController::class, 'save'])->whereNumber(['exam', 'subject'])
            ->middleware('permission.route:manage-result.make,manage-result.bulk.store')->name('exams.marks.save');
        Route::get('exams/{exam}/classes/{class}/marks', [ClassMarksController::class, 'show'])->whereNumber(['exam', 'class'])
            ->middleware('permission.route:manage-result.make,manage-result.bulk.store')->name('exams.class-marks.show');
        Route::put('exams/{exam}/classes/{class}/marks', [ClassMarksController::class, 'save'])->whereNumber(['exam', 'class'])
            ->middleware('permission.route:manage-result.make,manage-result.bulk.store')->name('exams.class-marks.save');
        Route::get('exams/{exam}/remarks', [MarksController::class, 'remarks'])->whereNumber('exam')
            ->middleware('permission.route:manage-result.maketranscript')->name('exams.remarks.show');
        Route::put('exams/{exam}/remarks', [MarksController::class, 'saveRemarks'])->whereNumber('exam')
            ->middleware('permission.route:manage-result.maketranscript')->name('exams.remarks.save');
        Route::get('quizzes', [QuizController::class, 'index'])
            ->middleware('permission.route:quizzes.index')->name('quizzes.index');
        Route::post('quizzes', [QuizController::class, 'store'])
            ->middleware('permission.route:quizzes.create')->name('quizzes.store');
        Route::put('quizzes/{id}', [QuizController::class, 'update'])->whereUuid('id')
            ->middleware('permission.route:quizzes.edit')->name('quizzes.update');
        Route::delete('quizzes/{id}', [QuizController::class, 'destroy'])->whereUuid('id')
            ->middleware('permission.route:quizzes.delete')->name('quizzes.destroy');
        Route::get('quizzes/{id}/results', [QuizController::class, 'results'])->whereUuid('id')
            ->middleware('permission.route:quizresult.index')->name('quizzes.results.show');
        Route::put('quizzes/{id}/results', [QuizController::class, 'saveResults'])->whereUuid('id')
            ->middleware('permission.route:quizresult.create')->name('quizzes.results.save');

        // Performance: teachers' monthly ratings of students.
        Route::get('student-reviews', [StudentReviewController::class, 'index'])
            ->middleware('permission.route:student-reviews.make')->name('student-reviews.index');
        Route::put('student-reviews', [StudentReviewController::class, 'update'])
            ->middleware('permission.route:student-reviews.make')->name('student-reviews.update');

        // Performance reports (D38)
        Route::middleware('permission.route:student-performance.index')->group(function () {
            Route::get('performance/students/{id}', [StudentReportController::class, 'student'])->whereNumber('id')->name('performance.student');
            Route::get('performance/classes/{id}', [StudentReportController::class, 'classOverview'])->whereNumber('id')->name('performance.class');
            Route::get('performance/classes/{id}/students', [StudentReportController::class, 'classStudents'])->whereNumber('id')->name('performance.class.students');
            Route::get('performance/classes/{id}/subjects/{subject}', [StudentReportController::class, 'subject'])->whereNumber(['id', 'subject'])->name('performance.subject');
            Route::get('performance/attention', [StudentReportController::class, 'attention'])->name('performance.attention');
            Route::get('performance/attendance', [StudentReportController::class, 'attendance'])->name('performance.attendance');
        });
        Route::middleware('permission.route:staff-performance.index')->group(function () {
            Route::get('performance/teachers', [StaffReportController::class, 'teachers'])->name('performance.teachers');
            Route::get('performance/teachers/{id}', [StaffReportController::class, 'teacher'])->whereNumber('id')->name('performance.teacher');
            Route::get('performance/employees', [StaffReportController::class, 'employees'])->name('performance.employees');
            Route::get('performance/employees/{id}', [StaffReportController::class, 'employee'])->whereNumber('id')->name('performance.employee');
        });
        Route::middleware('permission.route:staff-appraisals.make')->group(function () {
            Route::get('staff-appraisals', [StaffAppraisalController::class, 'index'])->name('staff-appraisals.index');
            Route::post('staff-appraisals', [StaffAppraisalController::class, 'store'])->name('staff-appraisals.store');
            Route::put('staff-appraisals/{id}', [StaffAppraisalController::class, 'update'])->whereNumber('id')->name('staff-appraisals.update');
            Route::delete('staff-appraisals/{id}', [StaffAppraisalController::class, 'destroy'])->whereNumber('id')->name('staff-appraisals.destroy');
        });

        // A class's students on one sheet, with the permission of the single form.
        Route::get('classes/{class}/fee-sheet', [ClassSheetController::class, 'fees'])->whereNumber('class')
            ->middleware('permission.route:fee.update')->name('classes.fee-sheet.show');
        Route::put('classes/{class}/fee-sheet', [ClassSheetController::class, 'saveFees'])->whereNumber('class')
            ->middleware('permission.route:fee.update')->name('classes.fee-sheet.save');
        Route::get('classes/{class}/detail-sheet', [ClassSheetController::class, 'details'])->whereNumber('class')
            ->middleware('permission.route:students.edit')->name('classes.detail-sheet.show');
        Route::put('classes/{class}/detail-sheet', [ClassSheetController::class, 'saveDetails'])->whereNumber('class')
            ->middleware('permission.route:students.edit')->name('classes.detail-sheet.save');

        // Adding many records from Excel. The controller asks for the permission of the kind's own form.
        Route::delete('imports/runs/{id}', [ImportController::class, 'undo'])->whereNumber('id')->name('imports.undo');
        Route::get('imports/{type}', [ImportController::class, 'show'])->name('imports.show');
        Route::get('imports/{type}/template', [ImportController::class, 'template'])->name('imports.template');
        Route::post('imports/{type}/read', [ImportController::class, 'read'])->name('imports.read');
        Route::post('imports/{type}/check', [ImportController::class, 'check'])->name('imports.check');
        Route::post('imports/{type}', [ImportController::class, 'store'])->name('imports.store');

        // Fees (6.9). Same permissions as the classic screens.
        Route::get('invoices', [InvoiceController::class, 'index'])
            ->middleware('permission.route:fee.index')->name('invoices.index');
        // The collection sheet: many payments at once.
        Route::get('invoices/to-collect', [CollectionController::class, 'index'])
            ->middleware('permission.route:fee.collect.store')->name('invoices.to-collect');
        Route::post('invoices/payments', [CollectionController::class, 'store'])
            ->middleware('permission.route:fee.collect.store')->name('invoices.collect');
        Route::get('invoices/{id}', [InvoiceController::class, 'show'])->whereNumber('id')
            ->middleware('permission.route:fee.index')->name('invoices.show');
        Route::post('invoices/{id}/payment', [InvoiceController::class, 'pay'])->whereNumber('id')
            ->middleware('permission.route:fee.collect.store')->name('invoices.pay');
        Route::delete('invoices/{id}/payment', [InvoiceController::class, 'unpay'])->whereNumber('id')
            ->middleware('permission.route:fee.edit.invoice.post')->name('invoices.unpay');
        Route::get('students/{id}/new-invoice', [NewInvoiceController::class, 'preview'])->whereNumber('id')
            ->middleware('permission.route:fee.create,fee.bulk.create.invoice,fee.bulk.create.group.invoice')->name('invoices.preview');
        Route::post('students/{id}/invoices', [NewInvoiceController::class, 'store'])->whereNumber('id')
            ->middleware('permission.route:fee.create')->name('invoices.store');
        Route::post('invoices/bulk', [NewInvoiceController::class, 'bulk'])
            ->middleware('permission.route:fee.bulk.create.invoice,fee.bulk.create.group.invoice')->name('invoices.bulk');
        Route::put('invoices/{id}', InvoiceEditController::class)->whereNumber('id')
            ->middleware('permission.route:fee.edit.invoice.post')->name('invoices.update');
        Route::get('students/{id}/fees', [StudentFeeController::class, 'show'])->whereNumber('id')
            ->middleware('permission.route:fee.get.student.fee,fee.update')->name('students.fees.show');
        Route::put('students/{id}/fees', [StudentFeeController::class, 'update'])->whereNumber('id')
            ->middleware('permission.route:fee.update')->name('students.fees.update');
        Route::get('fees/scenario', [FeeScenarioController::class, 'show'])
            ->middleware('permission.route:fee-scenario.index')->name('fees.scenario.show');
        Route::put('fees/scenario', [FeeScenarioController::class, 'update'])
            ->middleware('permission.route:fee-scenario.update.scenario')->name('fees.scenario.update');

        // Finance and stock (6.10)
        Route::get('expenses', [ExpenseController::class, 'index'])->middleware('permission.route:expense.index')->name('expenses.index');
        Route::get('expenses/summary', [ExpenseController::class, 'summary'])->middleware('permission.route:expense.summary')->name('expenses.summary');
        Route::post('expenses', [ExpenseController::class, 'store'])->middleware('permission.route:expense.add')->name('expenses.store');
        Route::put('expenses/{id}', [ExpenseController::class, 'update'])->whereNumber('id')->middleware('permission.route:expense.edit')->name('expenses.update');
        Route::get('vendors', [VendorController::class, 'index'])->middleware('permission.route:vendors.index,vouchers.add,vouchers.edit')->name('vendors.index');
        Route::post('vendors', [VendorController::class, 'store'])->middleware('permission.route:vendors.add')->name('vendors.store');
        Route::put('vendors/{id}', [VendorController::class, 'update'])->whereNumber('id')->middleware('permission.route:vendors.edit')->name('vendors.update');
        Route::get('items', [ItemController::class, 'index'])->middleware('permission.route:items.index,vouchers.add,vouchers.edit')->name('items.index');
        Route::post('items', [ItemController::class, 'store'])->middleware('permission.route:items.add')->name('items.store');
        Route::put('items/{id}', [ItemController::class, 'update'])->whereNumber('id')->middleware('permission.route:items.edit')->name('items.update');
        Route::get('vouchers', [VoucherController::class, 'index'])->middleware('permission.route:vouchers.index')->name('vouchers.index');
        Route::get('vouchers/{id}', [VoucherController::class, 'show'])->whereNumber('id')->middleware('permission.route:vouchers.detail,vouchers.edit')->name('vouchers.show');
        Route::post('vouchers', [VoucherController::class, 'store'])->middleware('permission.route:vouchers.add')->name('vouchers.store');
        Route::put('vouchers/{id}', [VoucherController::class, 'update'])->whereNumber('id')->middleware('permission.route:vouchers.edit')->name('vouchers.update');

        // Library and notice board (6.11)
        Route::get('books', [BookController::class, 'index'])->middleware('permission.route:library.index')->name('books.index');
        Route::post('books', [BookController::class, 'store'])->middleware('permission.route:library.add')->name('books.store');
        Route::put('books/{id}', [BookController::class, 'update'])->whereNumber('id')->middleware('permission.route:library.edit')->name('books.update');
        Route::get('notices', [NoticeController::class, 'index'])->middleware('permission.route:noticeboard.index')->name('notices.index');
        Route::post('notices', [NoticeController::class, 'store'])->middleware('permission.route:noticeboard.create')->name('notices.store');
        Route::delete('notices/{id}', [NoticeController::class, 'destroy'])->whereNumber('id')->middleware('permission.route:noticeboard.delete')->name('notices.destroy');

        // Messages, logs and notifications (6.12)
        Route::get('messages/setup', [MessageController::class, 'setup'])->middleware('permission.route:msg-notifications.index')->name('messages.setup');
        Route::post('messages/preview', [MessageController::class, 'preview'])->middleware('permission.route:msg-notifications.index')->name('messages.preview');
        Route::post('messages', [MessageController::class, 'send'])->middleware(['permission.route:msg-notifications.send', 'throttle:20,1'])->name('messages.send');
        Route::get('message-logs', [MessageLogController::class, 'index'])->middleware('permission.route:msg-notifications.msg.log')->name('message-logs.index');
        Route::get('sms-history', [MessageLogController::class, 'smsHistory'])->middleware('permission.route:smsnotifications.history')->name('sms-history.index');
        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('notifications/{id}/read', [NotificationController::class, 'read'])->whereNumber('id')->name('notifications.read');

        // Promotions and seats (6.13a)
        Route::get('reports/seats', SeatsController::class)->middleware('permission.route:seatsreport')->name('reports.seats');
        Route::get('promotions/students', [PromotionController::class, 'students'])->middleware('permission.route:student-migrations.get,student-migrations.index')->name('promotions.students');
        Route::post('promotions', [PromotionController::class, 'store'])->middleware('permission.route:student-migrations.create')->name('promotions.store');

        // Users and roles (6.13b)
        Route::get('users', [UserController::class, 'index'])->middleware('permission.route:users.index')->name('users.index');
        Route::get('users/options', [UserController::class, 'options'])->middleware('permission.route:users.create,users.edit')->name('users.options');
        Route::post('users', [UserController::class, 'store'])->middleware('permission.route:users.create')->name('users.store');
        Route::put('users/{id}', [UserController::class, 'update'])->whereNumber('id')->middleware('permission.route:users.edit')->name('users.update');
        Route::post('users/{id}/login-as', [LoginAsController::class, 'store'])->whereNumber('id')->middleware('permission.route:users.login.as')->name('users.login-as');
        Route::get('roles', [RoleController::class, 'index'])->middleware('permission.route:roles.index')->name('roles.index');
        Route::get('roles/permissions', [RoleController::class, 'catalogue'])->middleware('permission.route:roles.create,roles.edit')->name('roles.permissions');
        Route::get('roles/{id}', [RoleController::class, 'show'])->whereNumber('id')->middleware('permission.route:roles.index')->name('roles.show');
        Route::post('roles', [RoleController::class, 'store'])->middleware('permission.route:roles.create')->name('roles.store');
        Route::put('roles/{id}', [RoleController::class, 'update'])->whereNumber('id')->middleware('permission.route:roles.edit')->name('roles.update');

        // System settings (6.13c)
        Route::get('settings', [SettingsController::class, 'show'])->middleware('permission.route:system-setting.index')->name('settings.show');
        Route::put('settings/general', [SettingsController::class, 'general'])->middleware('permission.route:system-setting.update')->name('settings.general');
        Route::put('settings/display', [SettingsController::class, 'display'])->middleware('permission.route:system-setting.update')->name('settings.display');
        Route::post('settings/logo', [SettingsController::class, 'uploadLogo'])->middleware('permission.route:system-setting.update')->name('settings.logo.upload');
        Route::delete('settings/logo', [SettingsController::class, 'removeLogo'])->middleware('permission.route:system-setting.update')->name('settings.logo.remove');
        Route::put('settings/integrations', [SettingsController::class, 'integrations'])->middleware('permission.route:system-setting.update')->name('settings.integrations');
        Route::put('settings/notifications', [SettingsController::class, 'notifications'])->middleware('permission.route:system-setting.notification.settings')->name('settings.notifications');
        Route::get('settings/performance', [PerformanceSettingsController::class, 'show'])->middleware('permission.route:system-setting.index')->name('settings.performance');
        Route::put('settings/performance', [PerformanceSettingsController::class, 'update'])->middleware('permission.route:system-setting.update')->name('settings.performance.update');
        Route::get('settings/modules', [SettingsController::class, 'moduleSettings'])->middleware('permission.route:system-setting.module.permissions')->name('settings.modules');
        Route::put('settings/modules', [SettingsController::class, 'updateModules'])->middleware('permission.route:system-setting.module.permissions')->name('settings.modules.update');
    });
});
