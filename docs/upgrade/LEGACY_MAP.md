# Old screens → new UI

Every named route of the old screens (`routes/tenant_web.php`) and where its work is done in the new UI.
A test (`LegacyRouteMapTest`) fails when a route is added or removed without updating this list, so 7.2
cannot remove anything that is not mapped.

Status: **covered** = the new UI does it (checked against the Phase 6 tests); **kept** = still needed
after the cutover or until 7.1; **decision** = waits on Muhammad; **dead** = broken already, safe to delete.

Counts: covered 189, dead 1, decision 5, kept 9 (of 204).

| Route name | Method and path | Status | New place / note |
|---|---|---|---|
| `academic-sessions.create` | POST `academic-sessions/create` | covered | `/app/academic-sessions` |
| `academic-sessions.index` | GET `academic-sessions` | covered | `/app/academic-sessions` |
| `attendance-leave.delete` | POST `attendance-leave/delete` | covered | `/app/attendance/leave` |
| `attendance-leave.edit` | GET `attendance-leave/edit/{id}` | covered | `/app/attendance/leave` |
| `attendance-leave.get.data` | GET `attendance-leave/getData` | covered | `/app/attendance/leave` (list data now comes from the SPA API) |
| `attendance-leave.index` | GET `attendance-leave` | covered | `/app/attendance/leave` |
| `attendance-leave.make` | POST `attendance-leave/make` | covered | `/app/attendance/leave` |
| `attendance-leave.update` | POST `attendance-leave/update/{id}` | covered | `/app/attendance/leave` |
| `dashboard` | GET `dashboard` | covered | `/app` |
| `employee-attendance.index` | GET `employee-attendance` | covered | `/app/attendance/employees` |
| `employee-attendance.make` | GET `employee-attendance/make` | covered | `/app/attendance/employees` |
| `employee-attendance.make.post` | POST `employee-attendance/make` | covered | `/app/attendance/employees` |
| `employee-attendance.report` | GET `employee-attendance/report` | covered | `/app/attendance/employees` |
| `employee.add` | POST `employee/add` | covered | `/app/employees` |
| `employee.edit` | GET `employee/edit/{id}` | covered | `/app/employees` |
| `employee.edit.post` | POST `employee/edit/{id}` | covered | `/app/employees` |
| `employee.find` | GET `employee/find` | covered | `/app/employees` (list data now comes from the SPA API) |
| `employee.grid` | GET `employee/grid` | covered | `/app/employees` (list data now comes from the SPA API) |
| `employee.image` | GET `employee/image/{id}` | covered | Photos now come from the SPA API |
| `employee.index` | GET `employee` | covered | `/app/employees` |
| `employee.profile` | GET `employee/profile/{id}` | covered | `/app/employees` |
| `exam-grades.index` | GET `exam-grades` | covered | `/app/exam-grades` |
| `exam-grades.update` | POST `exam-grades/update` | covered | `/app/exam-grades` |
| `exam-reports.average.result` | POST `exam-reports/average-result` | covered | `/app/exam-reports` (prints under `/print/exams/*`) |
| `exam-reports.award.list` | POST `exam-reports/award-list` | covered | `/app/exam-reports` (prints under `/print/exams/*`) |
| `exam-reports.class.transcripts` | POST `exam-reports/class-transcripts` | covered | `/app/exam-reports` (prints under `/print/exams/*`) |
| `exam-reports.find.student` | GET `exam-reports/findstu` | covered | `/app/exam-reports` (prints under `/print/exams/*`) (list data now comes from the SPA API) |
| `exam-reports.index` | GET `exam-reports` | covered | `/app/exam-reports` (prints under `/print/exams/*`) |
| `exam-reports.result.transcript` | POST `exam-reports/result-transcript` | covered | `/app/exam-reports` (prints under `/print/exams/*`) |
| `exam-reports.tabulation.sheet` | POST `exam-reports/tabulation-sheet` | covered | `/app/exam-reports` (prints under `/print/exams/*`) |
| `exam-reports.update.rank` | POST `exam-reports` | kept | The rank form on the printed tabulation sheet (`/print/exams/tabulation`) still posts here. Move it to the SPA API before removing |
| `exam.add` | POST `exam/add` | covered | `/app/exams` |
| `exam.edit` | GET `exam/edit/{id}` | covered | `/app/exams` |
| `exam.edit.post` | POST `exam/edit/{id}` | covered | `/app/exams` |
| `exam.index` | GET `exam` | covered | `/app/exams` |
| `expense.add` | POST `expense/add` | covered | `/app/expenses` |
| `expense.edit` | GET `expense/edit/{id}` | covered | `/app/expenses` |
| `expense.edit.post` | POST `expense/edit/{id}` | covered | `/app/expenses` |
| `expense.index` | GET `expense` | covered | `/app/expenses` |
| `expense.summary` | GET `expense/summary` | covered | `/app/expenses` (summary) |
| `fee-collection-reports.daily.fee.collection` | POST `fee-collection-reports/daily-fee-collection` | covered | `/app/fees/reports` (prints under `/print/fees/reports/*`) |
| `fee-collection-reports.fee.receipts.statment` | POST `fee-collection-reports/fee-receipts-statment` | covered | `/app/fees/reports` (prints under `/print/fees/reports/*`) |
| `fee-collection-reports.free.ship.students` | POST `fee-collection-reports/freeship-students` | covered | `/app/fees/reports` (prints under `/print/fees/reports/*`) |
| `fee-collection-reports.index` | GET `fee-collection-reports` | covered | `/app/fees/reports` (prints under `/print/fees/reports/*`) |
| `fee-collection-reports.unpaid.fee.statment` | POST `fee-collection-reports/unpaid-fee-statment` | covered | `/app/fees/reports` (prints under `/print/fees/reports/*`) |
| `fee-collection-reports.yearly.collection.statment` | POST `fee-collection-reports/yearly-collection-statment` | covered | `/app/fees/reports` (prints under `/print/fees/reports/*`) |
| `fee-scenario.index` | GET `fee-scenario` | covered | `/app/fees/default-fees` |
| `fee-scenario.update.scenario` | POST `fee-scenario/update` | covered | `/app/fees/default-fees` |
| `fee.bulk.create.group.invoice` | POST `fee/bulk-create-group-invoice` | covered | `/app/fees/bulk` |
| `fee.bulk.create.invoice` | POST `fee/bulk-create-invoice` | covered | `/app/fees/bulk` |
| `fee.bulk.print.invoice` | GET `fee/bulk-print-invoice` | covered | `/print/fees/invoices` |
| `fee.chalan.print` | GET `fee/chalan/{id}` | covered | `/print/fees/chalan/{id}` |
| `fee.collect.store` | POST `fee/collect` | covered | `/app/fees/invoices/:id` (take payment) |
| `fee.create` | GET `fee/create` | covered | `/app/fees/new` |
| `fee.create.store` | POST `fee/create/{id}` | covered | `/app/fees/new` |
| `fee.edit.invoice` | GET `fee/edit-invoice` | covered | `/app/fees/invoices/:id/edit` |
| `fee.edit.invoice.post` | POST `fee/edit-invoice` | covered | `/app/fees/invoices/:id/edit` |
| `fee.findstu` | GET `fee/findstu` | covered | `/app/fees` (list data now comes from the SPA API) |
| `fee.get.invoice.collect` | GET `fee/collect` | covered | `/app/fees/invoices/:id` (take payment) |
| `fee.get.student.fee` | GET `fee/update` | covered | Student profile, Fees card (change fees) |
| `fee.group.chalan.print` | GET `fee/group-chalan/{guardian_id}` | covered | `/print/fees/family-chalan/{guardian}` |
| `fee.index` | GET `fee` | covered | `/app/fees` |
| `fee.invoice.print` | GET `fee/invoice/{id}` | covered | `/print/fees/invoice/{id}` |
| `fee.update` | POST `fee/update` | covered | Student profile, Fees card (change fees) |
| `guardian.add` | POST `guardians/add` | covered | `/app/guardians` |
| `guardian.edit` | GET `guardians/edit/{id}` | covered | `/app/guardians` |
| `guardian.edit.post` | POST `guardians/edit/{id}` | covered | `/app/guardians` |
| `guardian.grid` | GET `guardians/grid` | covered | `/app/guardians` (list data now comes from the SPA API) |
| `guardian.index` | GET `guardians` | covered | `/app/guardians` |
| `guardian.profile` | GET `guardians/profile/{id}` | covered | `/app/guardians` |
| `items.add` | POST `items/add` | covered | `/app/items` |
| `items.edit` | GET `items/edit/{id}` | covered | `/app/items` |
| `items.edit.post` | POST `items/edit/{id}` | covered | `/app/items` |
| `items.index` | GET `items` | covered | `/app/items` |
| `library.add` | POST `library/add` | covered | `/app/library` |
| `library.edit` | GET `library/edit/{id}` | covered | `/app/library` |
| `library.edit.post` | POST `library/edit/{id}` | covered | `/app/library` |
| `library.index` | GET `library` | covered | `/app/library` |
| `login` | GET `login` | kept | Until 7.1: the new UI has `/app/login` |
| `login.post` | POST `login` | kept | Until 7.1 |
| `logout` | GET `logout` | kept | Until 7.1 |
| `manage-classes.add` | POST `manage-classes/add` | covered | `/app/classes` |
| `manage-classes.edit` | GET `manage-classes/edit/{id}` | covered | `/app/classes` |
| `manage-classes.edit.post` | POST `manage-classes/edit/{id}` | covered | `/app/classes` |
| `manage-classes.index` | GET `manage-classes` | covered | `/app/classes` |
| `manage-result.attributes` | GET `manage-result/resultattributes` | covered | `/app/results` |
| `manage-result.bulk.get.students` | POST `manage-result/bulk/get-students` | covered | `/app/results` (list data now comes from the SPA API) |
| `manage-result.bulk.index` | GET `manage-result/bulk` | covered | `/app/results` |
| `manage-result.bulk.store` | POST `manage-result/bulk` | covered | `/app/results` |
| `manage-result.index` | GET `manage-result` | covered | `/app/results` |
| `manage-result.make` | GET `manage-result/make` | covered | `/app/results` |
| `manage-result.maketranscript` | GET `manage-result/maketranscript` | covered | `/app/results` (remarks) |
| `manage-result.maketranscript.create` | POST `manage-result/maketranscript` | covered | `/app/results` (remarks) |
| `manage-result.result` | POST `manage-result/make` | covered | `/app/results` |
| `manage-sections.add` | POST `manage-sections/add` | covered | `/app/classes` |
| `manage-sections.edit` | GET `manage-sections/edit/{id}` | covered | `/app/classes` |
| `manage-sections.edit.post` | POST `manage-sections/edit/{id}` | covered | `/app/classes` |
| `manage-sections.index` | GET `manage-sections` | covered | `/app/classes` |
| `manage-subjects.add` | POST `manage-subjects/add` | covered | `/app/subjects` |
| `manage-subjects.edit` | GET `manage-subjects/edit/{id}` | covered | `/app/subjects` |
| `manage-subjects.edit.post` | POST `manage-subjects/edit/{id}` | covered | `/app/subjects` |
| `manage-subjects.index` | GET `manage-subjects` | covered | `/app/subjects` |
| `msg-notifications.get.data` | POST `msg-notifications/get/data` | covered | `/app/messages` (list data now comes from the SPA API) |
| `msg-notifications.index` | GET `msg-notifications` | covered | `/app/messages` |
| `msg-notifications.msg.log` | GET `msg-notifications/logs` | covered | `/app/messages/log` |
| `msg-notifications.send` | POST `msg-notifications/messsage-send` | covered | `/app/messages` |
| `noticeboard.create` | POST `noticeboard/create` | covered | `/app/notices` |
| `noticeboard.delete` | POST `noticeboard/delete` | covered | `/app/notices` |
| `noticeboard.index` | GET `noticeboard` | covered | `/app/notices` |
| `notifications.log` | GET `notifications` | covered | `/app/notifications` |
| `notifications.log.read` | POST `notifications/{id}` | covered | `/app/notifications` |
| `password.email` | POST `password/email` | kept | Until 7.1: `/app/forgot-password` |
| `password.reset` | GET `password/reset/{token}` | kept | Until 7.1: `/app/reset-password/:token`; reset emails link here |
| `password.update` | POST `password/reset` | kept | Until 7.1 |
| `quizresult.create` | POST `quizresult/create` | covered | `/app/quizzes/:id` (marks) |
| `quizresult.index` | GET `quizresult/{id}` | covered | `/app/quizzes/:id` (marks) |
| `quizzes.create` | POST `quizzes/create` | covered | `/app/quizzes` |
| `quizzes.delete` | POST `quizzes/delete` | covered | `/app/quizzes` |
| `quizzes.edit` | GET `quizzes/edit/{id}` | covered | `/app/quizzes` |
| `quizzes.get.data` | GET `quizzes/getData` | covered | `/app/quizzes` (list data now comes from the SPA API) |
| `quizzes.index` | GET `quizzes` | covered | `/app/quizzes` |
| `quizzes.update` | POST `quizzes/update/{id}` | covered | `/app/quizzes` |
| `roles.create` | POST `roles/create` | covered | `/app/roles` |
| `roles.edit` | GET `roles/edit/{id}` | covered | `/app/roles` |
| `roles.index` | GET `roles` | covered | `/app/roles` |
| `roles.update` | POST `roles/update/{id}` | covered | `/app/roles` |
| `routines.add` | POST `routines/add` | covered | `/app/timetable` |
| `routines.delete` | POST `routines/delete` | covered | `/app/timetable` |
| `routines.edit` | GET `routines/edit/{id}` | covered | `/app/timetable` |
| `routines.edit.post` | POST `routines/edit/{id}` | covered | `/app/timetable` |
| `routines.index` | GET `routines` | covered | `/app/timetable` |
| `routines.print` | GET `routines/print/{class}/{section?}` | covered | `/app/timetable` (Print) |
| `seatsreport` | GET `seats-report` | covered | `/app/seats` |
| `smsnotifications.history` | POST `smsnotifications/history` | decision | B38, as above |
| `smsnotifications.index` | GET `smsnotifications` | decision | B38: the classic SMS screen never sends. Messages (`/app/messages`) replaces it once Muhammad agrees |
| `smsnotifications.sendbulksms` | POST `smsnotifications/send-bulk` | decision | B38, as above |
| `smsnotifications.sendsms` | POST `smsnotifications/send` | decision | B38, as above |
| `student-attendance.index` | GET `student-attendance` | covered | `/app/attendance/students` |
| `student-attendance.make` | GET `student-attendance/make` | covered | `/app/attendance/students` |
| `student-attendance.make.post` | POST `student-attendance/make` | covered | `/app/attendance/students` |
| `student-attendance.report` | GET `student-attendance/report` | covered | `/app/attendance/students` |
| `student-migrations.create` | POST `student-migrations/create` | covered | `/app/promotions` |
| `student-migrations.get` | GET `student-migrations/students` | covered | `/app/promotions` (list data now comes from the SPA API) |
| `student-migrations.index` | GET `student-migrations` | covered | `/app/promotions` |
| `students.add` | POST `students/add` | covered | `/app/students/new` |
| `students.card` | GET `students/id-card/{id}` | covered | `/app/students/:id/id-card` |
| `students.certificate.create` | POST `students/certificate` | covered | `/app/students/:id/certificates/new` |
| `students.certificate.get` | GET `students/certificate/{action}` | covered | `/app/certificates/:id` |
| `students.create.visitor` | POST `students/{id}/visitor` | covered | `/app/enquiries/:id` (Admit) |
| `students.edit` | GET `students/edit/{id}` | covered | `/app/students/:id/edit` |
| `students.edit.post` | POST `students/edit/{id}` | covered | `/app/students/:id/edit` |
| `students.grid` | GET `students/grid` | covered | `/app/students` (list data now comes from the SPA API) |
| `students.guardians.list` | GET `students/guardians/list` | covered | `/app/students` (list data now comes from the SPA API) |
| `students.image` | GET `students/image/{id}` | covered | Photos now come from the SPA API |
| `students.index` | GET `students` | covered | `/app/students` |
| `students.interview.get` | GET `students/interview/{id}` | covered | `/app/students/:id/interview` |
| `students.interview.update.create` | POST `students/interview/{id}` | covered | `/app/students/:id/interview` |
| `students.leave` | POST `students/leave/{id}` | covered | `/app/students/:id` (Mark as left) |
| `students.profile` | GET `students/profile/{id}` | covered | `/app/students/:id` |
| `students.show.visitor` | GET `students/{id}/visitor` | covered | `/app/enquiries/:id` (Admit) |
| `system-setting.history` | POST `system-setting/history` | dead | No controller method exists; the route fails if called. Remove in 7.2 |
| `system-setting.index` | GET `system-setting` | covered | `/app/settings` |
| `system-setting.logo` | GET `system-setting/logo` | kept | Serves the school logo to the new UI and printouts. Keep (or move into the SPA API) when the old screens go |
| `system-setting.module.permissions` | POST `system-setting/module-permissions` | covered | `/app/settings` |
| `system-setting.notification.settings` | POST `system-setting/notification-settings/{id}` | covered | `/app/settings` |
| `system-setting.print.invoice.history` | GET `system-setting/print-invoice-history` | covered | `/print/system-invoices` |
| `system-setting.update` | POST `system-setting/update` | covered | `/app/settings` |
| `teacher-attendance.index` | GET `teacher-attendance` | covered | `/app/attendance/teachers` |
| `teacher-attendance.make` | GET `teacher-attendance/make` | covered | `/app/attendance/teachers` |
| `teacher-attendance.make.post` | POST `teacher-attendance/make` | covered | `/app/attendance/teachers` |
| `teacher-attendance.report` | GET `teacher-attendance/report` | covered | `/app/attendance/teachers` |
| `teacher.add` | POST `teacher/add` | covered | `/app/teachers` |
| `teacher.edit` | GET `teacher/edit/{id}` | covered | `/app/teachers` |
| `teacher.edit.post` | POST `teacher/edit/{id}` | covered | `/app/teachers` |
| `teacher.find` | GET `teacher/find` | covered | `/app/teachers` (list data now comes from the SPA API) |
| `teacher.grid` | GET `teacher/grid` | covered | `/app/teachers` (list data now comes from the SPA API) |
| `teacher.image` | GET `teacher/image/{id}` | covered | Photos now come from the SPA API |
| `teacher.index` | GET `teacher` | covered | `/app/teachers` |
| `teacher.profile` | GET `teacher/profile/{id}` | covered | `/app/teachers` |
| `tenant.inactive` | GET `inactive-tenant` | kept | Page shown when a school is switched off; not a screen to replace |
| `user-settings.change.session` | POST `user-settings/changesession` | covered | `/app/account` |
| `user-settings.index` | GET `user-settings` | covered | `/app/account` |
| `user-settings.password.update` | POST `user-settings/changepwd` | covered | `/app/account` |
| `users` | GET `users/login/{id}` | decision | "Log in as user": not in the new UI. The classic one lets anyone with this permission sign in as any user, Developer included (B44). Needs Muhammad's choice |
| `users.create` | POST `users/create` | covered | `/app/users` |
| `users.edit` | GET `users/edit/{id}` | covered | `/app/users` |
| `users.index` | GET `users` | covered | `/app/users` |
| `users.update` | POST `users/edit/{id}` | covered | `/app/users` |
| `vendors.add` | POST `vendors/add` | covered | `/app/vendors` |
| `vendors.edit` | GET `vendors/edit/{id}` | covered | `/app/vendors` |
| `vendors.edit.post` | POST `vendors/edit/{id}` | covered | `/app/vendors` |
| `vendors.index` | GET `vendors` | covered | `/app/vendors` |
| `visitors.create` | POST `visitors/create` | covered | `/app/enquiries` |
| `visitors.delete` | POST `visitors/delete` | covered | `/app/enquiries` |
| `visitors.edit` | GET `visitors/edit/{id}` | covered | `/app/enquiries` |
| `visitors.grid` | GET `visitors/grid` | covered | `/app/enquiries` (list data now comes from the SPA API) |
| `visitors.index` | GET `visitors` | covered | `/app/enquiries` |
| `visitors.profile` | GET `visitors/profile/{id}` | covered | `/app/enquiries` |
| `visitors.update` | POST `visitors/update/{id}` | covered | `/app/enquiries` |
| `vouchers.add` | POST `vouchers/add` | covered | `/app/vouchers` |
| `vouchers.detail` | GET `vouchers/details/{id}` | covered | `/app/vouchers` |
| `vouchers.edit` | GET `vouchers/edit/{id}` | covered | `/app/vouchers` |
| `vouchers.edit.post` | POST `vouchers/edit/{id}` | covered | `/app/vouchers` |
| `vouchers.index` | GET `vouchers` | covered | `/app/vouchers` |
