# Mobile API

All new endpoints live under `/api/mobile/v1` on each school's own address (tenant routes), except the school
lookup, which is on the central (landlord) address. "Today" says what exists on `upgrade/laravel-13-vue-spa`
(2026-12-27). Status: **Keep** (same behaviour, new path), **Change**, **New**.

## 1. Conventions

- **Auth:** Laravel Passport bearer tokens. Scopes: `guardian` (Aligarh Parents), `staff` (Aligarh Staff, new),
  `tms` (Aligarh Attendance). A token works only with its own scope (`scope:` middleware) and `auth.active`.
- **Refresh:** `POST /api/mobile/v1/{app}/token/refresh` with the refresh token; access tokens live 1 hour,
  refresh tokens 30 days.
- **Answers:** `{ "data": …, "meta": { … } }`, camelCase keys, dates as `YYYY-MM-DD`, times as ISO 8601 with the
  school's offset, money as integers in rupees. Lists are paginated: `?page=&perPage=` (max 50), `meta.page`,
  `meta.perPage`, `meta.total`.
- **Errors:** `{ "message": "…", "errors": { field: [..] } }` with 401, 403, 404, 409, 422 or 429. Someone
  else's record answers **404**, the same as one that does not exist.
- **Permissions:** the same names as the web app (`permission.route:student-attendance.make` and so on).
  `GET …/me` returns the permissions so the app can hide what the role can't do.
- **Photos:** short-lived signed links through the file store (`App\Support\Photos`), never base64 in JSON.
- **Rate limits:** sign-in uses the existing `sign-in` limiter; everything else 60 requests a minute per token.
- **Spec:** every endpoint gets OpenAPI attributes in `app/OpenApi/Mobile/*` and shows at `/api/documentation`.

## 2. Shared endpoints

| Endpoint | Today | Status | Notes |
|---|---|---|---|
| `GET /api/schools/lookup?code=` (landlord) | None | New | School code → web address, name, crest link, time zone. Unknown code: 404 |
| `POST /{app}/token/refresh` | None | New | Refresh token → new access token |
| `POST, DELETE /{app}/devices` | None | New | Save or remove this phone's Expo push token (`devices` table: user, app, token, platform, last_seen) |
| `GET /{app}/school` | None | New | Name, crest, phone, office hours, current academic session, time zone, late time |

Push alerts are a new channel beside SMS and WhatsApp in `NotificationsSetting`, so each school switches
each alert on or off: absent today, fee voucher issued, fee overdue, result published, notice posted, leave answered.

## 3. Endpoints by app

### Aligarh Parents (`/api/mobile/v1/guardian`, scope `guardian`)

| Endpoint | Today | Status | Notes |
|---|---|---|---|
| `POST /login` | `POST /api/guardian/login` | Change | Also returns the refresh token and the children in one profile shape |
| `POST /password/forgot`, `POST /password/reset` | None | New | 6-digit code by SMS to the guardian's saved phone |
| `PUT /password` | None | New | Change password while signed in |
| `POST /logout` | `POST /api/guardian/logout` | Keep | Also removes the device token |
| `GET /me` | `GET /api/guardian/user` | Change | Guardian with each child's class, section, GR number and photo link |
| `GET /dashboard` | `GET /api/guardian/home` | Change | Per child: today's status and time in, fee due, last result, current period, unread count |
| `GET /students/{id}/attendance?month=` | `GET /api/guardian/attendance/{id}` (this month only) | Change | Any month, with totals and the school's holidays |
| `GET, POST /students/{id}/leaves` | None | New | `attendance_leaves` (person morph); the class teacher answers in Aligarh Staff |
| `GET /students/{id}/invoices` | `POST /api/guardian/fee` (last invoice only) | Change | All invoices with lines, due date, late fee, status |
| `GET /invoices/{id}/challan.pdf` | Web app only | New | Same PDF as `fees/chalan/{id}` |
| `GET /students/{id}/exams?session=` | `POST /api/guardian/exams` | Change | GET; adds the teacher's remark |
| `GET /students/{id}/exams/{exam}/report.pdf` | Web app only | New | The transcript PDF |
| `GET /students/{id}/quizzes` | `GET /api/guardian/quiz/{id}` | Keep | Adds title and total marks |
| `GET /students/{id}/timetable` | `GET /api/guardian/routines` (every class) | Change | Only the child's class and section, with teacher names |
| `GET /students/{id}/homework?date=` | None | New | Shows what Aligarh Staff posts (suggested feature) |
| `GET /notices` | `GET /api/guardian/noticeboard` | Change | Paginated, read or unread, audience `everyone` or the child's class |
| `GET /alerts`, `POST /alerts/{id}/read` | None | New | Personal alerts |
| `GET /students/{id}/id-card` | Web app only | New | Card details and the signed QR |
| `GET /students/{id}/photo` | `GET /api/guardian/students/image/{id}` | Keep | Signed link |

### Aligarh Staff (`/api/mobile/v1/staff`, scope `staff`, new)

| Endpoint | Today | Status | Permission | Notes |
|---|---|---|---|---|
| `POST /login` | Teachers use `/api/tms/login` | New | Teacher or employee user | Issues a `staff` token |
| `POST /logout` | None | New | — | |
| `GET /me` | None | New | — | Profile, role, permissions, classes led and taught, today's check-in |
| `GET /dashboard` | None | New | — | Next period, roll calls not done, marks due, leave requests waiting, unread notices |
| `GET /me/attendance?month=` | None | New | — | Own month |
| `GET /timetable?day=` | Web app `timetable/teachers/{id}` | New | `routines.index` or own | Routines where `teacher_id` is me |
| `GET /classes` | None | New | — | Sections I lead (`sections.teacher_id`) or teach (routines, subjects) |
| `GET, PUT /sections/{id}/attendance?date=` | Web app `attendance/students` | New | View: own classes. Change: `student-attendance.make` | Reuse `StudentAttendanceController` sheet/save; shows gate scan times |
| `GET /exams` | Web app `exams` | New | `manage-result.index` | Current session, subjects I teach |
| `GET, PUT /exams/{exam}/marks/{subject}?section=` | Web app `exams/{exam}/marks/{subject}` | New | `manage-result.make` | Reuse `MarksController` logic and the grade table |
| `GET, POST, PUT /quizzes` | Web app `quizzes` | New | `quizzes.index` / `.create` / `.edit` | Own quizzes |
| `PUT /quizzes/{id}/results` | Web app `quizzes/{id}/results` | New | `quizresult.create` | |
| `GET, POST /notices` | Web app `notices` | New | `noticeboard.index` / `.create` | Adds `audience` (everyone, staff, class) and `class_id` columns to `notice_boards` |
| `GET, PUT /leave-requests` | Web app `attendance/leaves` | New | `attendance-leave.index` / `.edit` | Parents' requests for my sections; approve or decline with a note |
| `GET, POST /me/leaves` | None | New | — | Own leave to the office |
| `GET /students?search=`, `GET /students/{id}` | Web app `students` | New | `students.profile` | Only students in my sections unless the role covers all |
| `GET, POST /homework` | None | New | New permission `homework.create` | Suggested: new `homework` table (class, section, subject, date, text, created_by) |

### Aligarh Attendance (`/api/mobile/v1/tms`, scope `tms`)

| Endpoint | Today | Status | Permission | Notes |
|---|---|---|---|---|
| `POST /login` | `POST /api/tms/login` (teachers and employees only) | Change | Any attendance permission | Lets a gate-desk user with only attendance permissions sign in |
| `POST /logout` | `POST /api/tms/logout` | Keep | — | |
| `GET /me` | `GET /api/tms/user` | Change | — | Adds the six attendance permissions |
| `POST /scan` | `POST /api/tms/attendance` (type and id) | Change | `*-attendance.make` for that kind | Takes the card's code (signed QR or GR number), marks present or late after the school's late time; answers with the person, photo link and `alreadyMarked` |
| `POST /scans/sync` | `POST /api/tms/cachedata` | Change | as above | Items `{ uuid, code, scannedAt, deviceId }`; saved on the scan's own date; idempotent by `uuid`; answers per item |
| `GET /scans?date=&type=` | None | New | `*-attendance.make` | Today's scans and counts |
| `DELETE /scans/{id}` | None | New | New permission `attendance-scan.undo` | Undo a wrong scan |
| `GET /people/search?q=` | None | New | any attendance permission | Name or GR number, across allowed kinds |
| `GET /sections` | Web app lookups | New | `student-attendance.make` | With counts marked today |
| `GET, PUT /attendance/students?section=&date=` | Web app `attendance/students` | New | `student-attendance.make` | Present, late, absent, leave |
| `GET, PUT /attendance/teachers?date=` | Web app `attendance/teachers` | New | `teacher-attendance.make` | |
| `GET, PUT /attendance/employees?date=` | Web app `attendance/employees` | New | `employee-attendance.make` | |
| `GET /reports/daily?date=` | Web app `attendance/*/report` | New | `*-attendance.report` | By class and for staff |
| `GET /reports/absent?date=` | None | New | `student-attendance.report` | Absent without leave, with days this month |
| `GET /people/{type}/{id}/attendance?month=` | Web app reports | New | matching `.report` | Month plus today's events |
| `GET /reports/export.pdf?from=&to=` | Web app printable | New | matching `.report` | Reuse `students_attendance` printable |

## 4. Backend build steps (this repository)

1. **Groundwork:** `routes/tenant_mobile.php` loaded under `/api/mobile/v1` with the tenancy middleware;
   `Passport::tokensCan` gains `staff`; refresh tokens on; `devices` migration; the landlord
   `schools/lookup` endpoint (a `code` column on tenants); JSON resources and the error shape; feature tests.
2. **Attendance data:** a `late_after` school setting; attendance `status` values present 1, absent 0, late 2
   (leave stays `leave_id`); a `attendance_scans` table (uuid, person morph, scanned_at, device_id, user_id)
   so each scan can be listed and undone; signed QR codes on ID cards (`ALG1.{S|T|E}.{id}.{sig}`, HMAC with the
   app key, 4–6 characters) with the GR number accepted as a fallback.
3. **Parents** endpoints, then **Attendance**, then **Staff**, each with its OpenAPI attributes and tests.
4. **Push:** the push channel in notification settings and jobs that send through Expo's push API.
5. Retire `/api/guardian/*` and `/api/tms/*` once the apps use the new paths (no app uses them today).

Every endpoint test covers: wrong scope 403, missing permission 403, another school's or family's record 404,
validation 422, and the happy path.
