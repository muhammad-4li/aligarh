# Implementation tracker

Status keys: ⬜ not started · 🟦 in progress · 🟨 waiting for review · ✅ reviewed and committed · ⏸ on hold

Update this file in the same commit as the work it describes.

## Decisions

| # | Question | Answer | Date |
|---|---|---|---|
| D1 | Target versions | Laravel 13, PHP 8.4 (VPS runs Docker, so PHP can be upgraded) | 2026-12-20 |
| D2 | Upgrade path | One Laravel major per part (8→9→10→11→12→13) | 2026-12-20 |
| D3 | UI rollout | SPA at `/app`, module by module; old screens and code stay until every module is compared and complete, then removed in Phase 7 | 2026-12-20 |
| D4 | SPA auth | Sanctum stateful cookie auth on the tenant domain; Passport kept for mobile APIs | 2026-12-20 |
| D5 | Permissions | Keep route-name permissions in DB; SPA routes declare the legacy name | 2026-12-20 |
| D6 | Printables | Stay as Blade + DomPDF, including per-tenant overrides | 2026-12-20 |
| D7 | Runtime config files | Move `feeses` and `certificates` config to a per-tenant settings table | 2026-12-20 |
| Q1 | Can the live server run PHP 8.4? | Yes. VPS with Docker; PHP and Laravel can be upgraded | 2026-12-20 |
| Q2 | Are the Guardian and TMS mobile apps in use? | Needed, but not in use today. Upgrade them with the rest; the API contract may be improved (no live clients to break) | 2026-12-20 |
| Q3 | OK to run old and new screens side by side? | Yes, until all modules are compared and complete | 2026-12-20 |
| Q4 | TypeScript or plain JavaScript? | TypeScript (adds `typescript`, `vue-tsc` and type packages as dev dependencies) | 2026-12-20 |
| Q5 | English only, or Urdu too? | Default: English only, i18n-ready so Urdu/RTL can be added later (not answered yet) | 2026-12-20 |
| Q6 | Colour theme OK? | Default: indigo + amber as in UI_DESIGN.md, tokens make it easy to change (not answered yet) | 2026-12-20 |

## Phase 0: Audit and plan

| Part | Work | Status |
|---|---|---|
| 0.1 | Audit code, versions, routes, views, packages | ✅ |
| 0.2 | Plan, architecture, UI direction, tracker (`docs/upgrade/`) | ✅ |

## Phase 1: Safety net

| Part | Work | Status |
|---|---|---|
| 1.1 | Docker dev setup: PHP 8.0 image for baseline, MySQL 8, Redis; `.env.example` complete | ⬜ |
| 1.2 | Commit `composer.lock` and `package-lock.json`; remove from `.gitignore` | ⬜ |
| 1.3 | Test base: landlord + tenant test databases, tenant factory, user/role factories, `actingAsRole()` helper | ⬜ |
| 1.4 | Smoke tests: login, logout, inactive tenant, every legacy index route returns 200 for Developer and 403 without permission | ⬜ |
| 1.5 | Characterization tests for money and grades: fee invoice totals, collection, result/grade calculation, promotion | ⬜ |
| 1.6 | GitHub Actions CI | ⬜ |
| 1.7 | Remove dead `/cmd` route and duplicate/backup files (`app - Copy.js`, `notice_board-with-lifetimesmsapi`) after check | ⬜ |

## Phase 2: Laravel 9 and 10

| Part | Work | Status |
|---|---|---|
| 2.1 | Laravel 9 on PHP 8.1: built-in CORS (drop fruitcake), `PreventRequestsDuringMaintenance`, spatie/laravel-ignition, Flysystem 3, Symfony Mailer, Passport 11, Sanctum 3, pin `*` packages | ⬜ |
| 2.2 | Laravel 10 on PHP 8.2: native types in skeleton, `$dates` → `$casts`, Passport 12, dependency bumps | ⬜ |
| 2.3 | Full test run + manual smoke of 10 key screens, notes in this file | ⬜ |

## Phase 3: Laravel 11, 12, 13

| Part | Work | Status |
|---|---|---|
| 3.1 | Laravel 11 on PHP 8.3: move to slim `bootstrap/app.php` (middleware, routes, exceptions), keep tenancy route files | ⬜ |
| 3.2 | Laravel 12 | ⬜ |
| 3.3 | Laravel 13 on PHP 8.4, Docker image `php:8.4-apache` | ⬜ |
| 3.4 | spatie/laravel-permission 6 → 8 (follow UPGRADING), permission cache reset in deploy | ⬜ |
| 3.5 | Passport 13 for Guardian/TMS, keep request/response contract; Sanctum 4 | ⬜ |
| 3.6 | barryvdh/laravel-dompdf 3 (check remote images, fonts, `sags` printables) | ⬜ |
| 3.7 | l5-swagger 12 + swagger-php attributes (convert 15 `@OA` files), drop doctrine/annotations | ⬜ |
| 3.8 | Replace larapack/config-writer with per-tenant settings table + import migration | ⬜ |
| 3.9 | Secure landlord webhook (`/api/client/*`) with shared secret | ⬜ |
| 3.10 | Remove Laravel Mix and old npm packages; add Vite build | ⬜ |

## Phase 4: API layer for the SPA

| Part | Work | Status |
|---|---|---|
| 4.1 | Sanctum stateful config for tenant domains, CSRF cookie, `/app` SPA shell route | ⬜ |
| 4.2 | `EnsurePermission` middleware (`permission.route:<legacy name>`) + tests | ⬜ |
| 4.3 | Auth API: login, logout, forgot/reset password, `GET /me` (user, session, modules, permissions); fix password `max:12` | ⬜ |
| 4.4 | Base pieces: list query (search/sort/filter/paginate), error format, money and date helpers | ⬜ |

## Phase 5: Front-end foundation

| Part | Work | Status |
|---|---|---|
| 5.1 | Vite + Vue 3 app bootstrap, Tailwind 4 tokens, Inter, dark mode | ⬜ |
| 5.2 | UI kit on Reka UI + cva (Button, Input, Select, Combobox, Dialog, Sheet, Dropdown, Tabs, Badge, Card, Tooltip, Skeleton, Pagination) | ⬜ |
| 5.3 | App shell: sidebar (permission aware), topbar, session switcher, `Ctrl+K` search, breadcrumbs, toasts | ⬜ |
| 5.4 | HTTP client, auth store, router guards, page titles, 403/404 pages | ⬜ |
| 5.5 | DataTable, FilterBar, form helpers (vee-validate + zod + server errors), MoneyInput, DatePicker, ConfirmDialog | ⬜ |
| 5.6 | i18n from `resources/lang` | ⬜ |
| 5.7 | Vitest setup + tests for the kit and lib | ⬜ |

## Phase 6: Module by module redesign

Each part: review old pages → tests → API → Vue pages → tests → review → commit.

| Part | Module | Legacy pages | API | UI | Tests | Status |
|---|---|---|---|---|---|---|
| 6.1 | Login, password reset, user settings, session switch | `login`, `auth/passwords/*`, `user_settings` | ⬜ | ⬜ | ⬜ | ⬜ |
| 6.2 | Dashboard | `dashboard` | ⬜ | ⬜ | ⬜ | ⬜ |
| 6.3 | Academic setup: classes, sections, subjects, academic sessions, exam grades | `classes`, `edit_class`, `sections`, `edit_section`, `subjects`, `edit_subject`, `academic_sessions`, `exam_grades` | ⬜ | ⬜ | ⬜ | ⬜ |
| 6.4 | Students, guardians, admission enquiries | `students`, `edit_student`, `student_profile(V2)`, `parent_interview`, `student_certificate`, `guardian`, `edit_guardian`, `guardian_profile`, `visitor_students`, `add/edit_visitor_student`, `visitor_student_profile`, ID card | ⬜ | ⬜ | ⬜ | ⬜ |
| 6.5 | Teachers, employees | `teacher`, `edit_teacher`, `teacher_profile(V2)`, `employee`, `edit_employee`, `employee_profile` | ⬜ | ⬜ | ⬜ | ⬜ |
| 6.6 | Attendance and leave | `students_attendance`, `teachers_attendance`, `employees_attendance`, `attendance_leave`, `edit_attendance_leave` | ⬜ | ⬜ | ⬜ | ⬜ |
| 6.7 | Timetable | `routines`, `edit_routine` | ⬜ | ⬜ | ⬜ | ⬜ |
| 6.8 | Exams, results, quizzes, exam reports | `exam`, `edit_exam`, `manage_result`, `bulk_make_result`, `make_transcript`, `quiz`, `edit_quiz`, quiz results, `exam_report` | ⬜ | ⬜ | ⬜ | ⬜ |
| 6.9 | Fees: invoices, collection, challans, group invoices, fee scenario, fee reports | `fee`, `fee/*`, `fee_scenario`, `fee_collection_report` | ⬜ | ⬜ | ⬜ | ⬜ |
| 6.10 | Finance and inventory: expenses, vendors, items, vouchers | `expense`, `edit_expense`, `vendor`, `edit_vendor`, `item`, `edit_item`, `voucher`, `edit_voucher`, `voucher_detail` | ⬜ | ⬜ | ⬜ | ⬜ |
| 6.11 | Library, notice board | `library`, `edit_book`, `notice_board` | ⬜ | ⬜ | ⬜ | ⬜ |
| 6.12 | Communication: SMS, messages, notifications, logs | `sms_notifications`, `notifications`, `msg_logs`, `logs` | ⬜ | ⬜ | ⬜ | ⬜ |
| 6.13 | Administration: users, roles, system settings, module permissions, promotions, seats report | `users`, `edit_user`, `roles`, `edit_role`, `system_setting`, `system_setting_module_permissions`, `student_migrations`, seats report | ⬜ | ⬜ | ⬜ | ⬜ |

## Phase 7: Cutover and clean-up

| Part | Work | Status |
|---|---|---|
| 7.1 | SPA becomes the default (`/` → `/app`), legacy routes redirect | ⬜ |
| 7.2 | Delete legacy admin views, `public/src` (Vue 2, jQuery, font-awesome), yajra datatables | ⬜ |
| 7.3 | Performance pass (bundle size, N+1 queries, indexes) and accessibility audit | ⬜ |
| 7.4 | Update `readme.md`, `.github/copilot-instructions.md`, deploy guide (PHP 8.4, `npm run build`, migrations for all tenants, cache clear) | ⬜ |

## Change log

| Date | Part | Note |
|---|---|---|
| 2026-12-20 | 0.1, 0.2 | Audit done, plan written. |
| 2026-12-20 | 0 | Reviewed by Muhammad; answers to Q1–Q4 recorded, defaults for Q5–Q6. |
