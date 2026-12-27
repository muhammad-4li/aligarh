# Aligarh mobile apps

Three mobile apps sit on top of the Aligarh school system. Each school's data stays in its own tenant
database; the apps reach a school through its own web address, found from a short school code.

| App (store name) | Code name | Who uses it | Token scope | Brief |
|---|---|---|---|---|
| **Aligarh Parents** | guardian | Parents and guardians | `guardian` | [apps/PARENTS.md](apps/PARENTS.md) |
| **Aligarh Staff** | staff | Teachers and office staff | `staff` (new) | [apps/STAFF.md](apps/STAFF.md) |
| **Aligarh Attendance** | tms | Anyone whose role can mark attendance (gate desk, office, teachers on duty) | `tms` | [apps/ATTENDANCE.md](apps/ATTENDANCE.md) |

TMS is only for marking and tracking attendance of students, teachers and office staff, by scanning ID cards
or marking by list, for users whose role has the attendance permissions. A teacher's classroom work (roll
call for their class, marks, quizzes, notices, leave answers) is in Aligarh Staff.

## Where things are

| Document | What it holds |
|---|---|
| [CLAUDE.md](CLAUDE.md) | Rules for Claude (and people) building the apps: stack, layout, conventions, definition of done |
| [API.md](API.md) | The mobile API: conventions, every endpoint (exists / change / new), backend build steps |
| [apps/](apps/) | One brief per app: screens, data, actions, permissions, states and acceptance checks |
| [../brand/BRAND.md](../brand/BRAND.md) | Brand guide: logo, colours, type, voice, names, files |
| Design canvas | <https://claude.ai/artifact/NTErjbe2meTwCT3sMhtg9L>: pages Guardian app, Staff app, Attendance app (TMS) and Branding, with every screen, the plans and the API tables |

## Status (2026-12-27)

- Designs and plans: done (canvas above). Brand chosen: The Learning Door; web app and favicons updated.
- Backend: today's `/api/guardian/*` and `/api/tms/*` endpoints exist (see API.md "Today"). The new
  `/api/mobile/v1/*` work has **not started**; start it only when Muhammad says so.
- Apps: not started. They go in a separate repository (suggested `aligarh-mobile`), see CLAUDE.md.
