# Aligarh Parents (guardian app)

For parents and guardians: each child's attendance, fees, results, timetable and school notices, alerts when
something needs them, and leave requests to the class teacher. Canvas page: **Guardian app**.
Tagline: "Your child's school day, every day." Icon: ink navy.

## Tabs

Home · Attendance · Fees · Results · More. A `ChildSwitcher` sits in every header; the chosen child stays
chosen until the parent changes it.

## Screens

| Screen (artboard) | Shows | Actions | API |
|---|---|---|---|
| Sign in (`G-Login`) | Brand header, school code with the found school, user ID, password | Sign in, forgot password | `schools/lookup`, `login`, `password/forgot` |
| Home (`G-Home`) | Greeting, child switcher, today's status and time in, 4 stat cards (attendance %, fee due, last result, quizzes), the current period, the latest notice | Open each area | `dashboard` |
| Attendance (`G-Attendance`) | Month calendar with present, absent, leave, holiday; totals and rate; recent absences | Change month, apply for leave | `students/{id}/attendance` |
| Fees (`G-Fees`) | This month's fee voucher with lines, due date, late fee, status; past payments | Download fee voucher PDF, how to pay | `students/{id}/invoices`, `invoices/{id}/challan.pdf` |
| Results (`G-Results`) | Exam tabs, overall % and grade ring, teacher's remark, marks by subject with bars | Download report card | `students/{id}/exams`, `report.pdf`, `quizzes` |
| Timetable (`G-Timetable`) | Day tabs; periods with time, subject, teacher; Now highlighted | Change day | `students/{id}/timetable` |
| Notices (`G-Notices`) | School notices and personal alerts, unread dots | Open, mark read | `notices`, `alerts` |
| Apply for leave (`G-Leave`) | Dates, reason chips, note, who receives it, earlier requests | Send | `students/{id}/leaves` |
| More (`G-More`) | Guardian profile, children, ID card, timetable, leave requests, quizzes, contact school, alerts switch, change password | Sign out | `me`, `school`, `devices`, `password` |

## Rules

- A parent sees only their own children (server returns 404 for anyone else's).
- Money shows as "Rs 4,500"; dates as "10 January"; the due date is always next to an unpaid amount.
- Alerts: absent today, fee voucher issued, fee overdue, result published, notice posted, leave answered.

## Acceptance checks

- With two children, switching child updates every tab without a reload.
- Offline: the last loaded home, attendance and fees show with the offline banner.
- A parent whose child left the school no longer sees that child.

## Later

Online fee payment, Urdu, homework diary view (when Aligarh Staff ships it), messages with the class teacher.
