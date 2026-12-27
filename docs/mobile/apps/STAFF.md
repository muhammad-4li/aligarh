# Aligarh Staff (teachers' and staff app)

A teacher's school day on one phone. Canvas page: **Staff app**. Tagline: "Less paperwork, more teaching."
Icon: garden teal. Token scope `staff` (new). Everything follows the user's role permissions, the same ones
the web app uses; gate scanning is in Aligarh Attendance, not here.

## Tabs

Home · Classes (roll call) · Timetable · Notices · More.

## Permissions

| Screen or action | Permission |
|---|---|
| Roll call: view own classes | Always (teacher of the section or of a period in it) |
| Roll call: change | `student-attendance.make` |
| Marks entry | `manage-result.make` |
| Quizzes | `quizzes.index`, `quizzes.create`, `quizzes.edit`, `quizresult.create` |
| Post a notice | `noticeboard.create` |
| Answer parents' leave | `attendance-leave.edit` |
| Student profile | `students.profile`, own classes unless the role covers all |
| Homework diary (suggested) | `homework.create` (new) |

## Screens

| Screen (artboard) | Shows | Actions | API |
|---|---|---|---|
| Sign in (`S-Login`) | Brand header, school code, user ID, password | Sign in | `schools/lookup`, `login` |
| Today (`S-Home`) | Own check-in, shortcuts (roll call, marks, quizzes), next class, to-do list | Open each | `dashboard`, `me` |
| Roll call (`S-ClassAttendance`) | Counts, note that it's filled from the gate, search, rows with P / A / L | All present, save | `sections/{id}/attendance` |
| Marks entry (`S-Marks`) | Exam, subject, section, out of, progress, rows with marks and grade | Save draft, submit | `exams`, `exams/{exam}/marks/{subject}` |
| Timetable (`S-Timetable`) | Day tabs; own periods, free periods, Now | Change day | `timetable` |
| Quizzes (`S-Quizzes`) | Quizzes with progress and shared state | New quiz, enter results | `quizzes`, `quizzes/{id}/results` |
| Notice board (`S-Notices`) | School / Staff only tabs; notices with author and class tag | Post (permission) | `notices` |
| Leave (`S-Leave`) | Parents' requests with dates, reason, note; own leave tab | Approve, decline, apply | `leave-requests`, `me/leaves` |
| Student (`S-Student`) | Attendance %, last result, last quiz, guardian with call and message, this week | Call, message | `students/{id}` |
| More (`S-More`) | Profile, own month of attendance, marks, quizzes, leave, homework diary, find a student, change password | Sign out | `me`, `me/attendance` |

## Suggested features (in the plan, build only when Muhammad says so)

- **Homework diary:** post today's homework per class; parents see it on Aligarh Parents' home.
- **Messages to parents:** short notes to one family, kept with the student's record.

## Acceptance checks

- A teacher without `student-attendance.make` sees roll call read-only, and the server refuses a change.
- Marks typed offline are kept as a draft and sent when online; submitting twice changes nothing.
- A teacher sees only students in their sections in search and profiles.
