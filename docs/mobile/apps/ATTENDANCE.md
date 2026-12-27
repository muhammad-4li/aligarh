# Aligarh Attendance (TMS app)

Only for marking and tracking attendance of **students, teachers and office staff**, by scanning ID cards
or marking by list, for users whose role has attendance permissions (a gate desk account, the office, a
teacher on gate duty). Code name TMS (`/api/…/tms`, token scope `tms`). Canvas page: **Attendance app (TMS)**.
Tagline: "Every arrival, counted." Icon: lamp gold.

## Tabs

Home · Mark · **Scan** (big gold centre button) · Reports · More. Tabs and the Students / Teachers / Office
staff switches show only when the role allows them.

## Permissions

| Permission (web app names) | Allows |
|---|---|
| `student-attendance.make` / `.report` | Scan and mark students / student reports |
| `teacher-attendance.make` / `.report` | Scan and mark teachers / teacher reports |
| `employee-attendance.make` / `.report` | Scan and mark office staff / staff reports |
| `attendance-scan.undo` (new) | Undo a wrong scan |

## Screens

| Screen (artboard) | Shows | Actions | API |
|---|---|---|---|
| Sign in (`T-Login`) | Brand header with a card being scanned, school code, user ID, password | Sign in | `schools/lookup`, `login` |
| Today (`T-Home`) | Students, staff and late counts; waiting-to-send banner; rings for students, teachers, office staff; classes with progress | Open a class, the report or the scan log | `reports/daily`, `scans` |
| Scan (`T-Scan`) | Camera frame, Students / Teachers and staff switch, torch; result sheet with photo, name, class, time and status | Type GR number, mark by list | `scan` (offline: queue) |
| Mark by list (`T-Mark`) | Students / Teachers / Office staff tabs, class picker, search, counts, rows with P, T (late), A, L | Rest present, save | `sections`, `attendance/students|teachers|employees` |
| Scan log (`T-Sync`) | Offline banner, counts, waiting scans, sent scans with filter | Send now, undo (permission) | `scans/sync`, `scans`, `DELETE scans/{id}` |
| Reports (`T-Reports`) | Today / week / month; present % by day; absent without leave | Open a person, download PDF | `reports/daily`, `reports/absent`, `export.pdf` |
| One person (`T-Person`) | Totals, month calendar, today's events (scan, roll call change) | — | `people/{type}/{id}/attendance` |
| More (`T-More`) | Gate phone mode, scan log, sound and vibration, what this account can do | Sign out | `me`, `devices` |

## Offline scanning rules

1. Every scan is written to expo-sqlite first: `{ uuid, code, scannedAt, deviceId, status: waiting }`, then sent.
2. The scanner never blocks on the network; the result sheet shows "Saved, will send" when offline.
3. Sync sends waiting scans in batches of 50 when online, on app start and every 60 seconds; the server is idempotent by `uuid`.
4. The day of `scannedAt` (school time zone) decides the attendance date.
5. The same card scanned twice in 2 minutes shows "Already in at 7:42" and sends nothing.

## Acceptance checks

- 300 scans in airplane mode, then online: all 300 saved once, on the right day.
- A user with only `student-attendance.make` sees no Teachers or Office staff tab, and the server refuses them anyway.
- Gate phone mode opens straight to the scanner after a restart.

## Later

Face check against the photo, NFC cards, a check-out scan at home time.
