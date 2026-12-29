# Implementation tracker

Status keys: ⬜ not started · 🟦 in progress · 🟨 waiting for review · ✅ reviewed and committed · ⏸ on hold

Update this file in the same commit as the work it describes.

## Decisions

| # | Question | Answer | Date |
|---|---|---|---|
| D1 | Target versions | Laravel 13, PHP 8.4 (VPS runs Docker, so PHP can be upgraded) | 2026-12-20 |
| D2 | Upgrade path | One Laravel major per part (8→9→10→11→12→13) | 2026-12-20 |
| D3 | UI rollout | SPA at `/app`, module by module; old screens and code stay until every module is compared and complete, then removed in Phase 7 | 2026-12-20 |
| D4 | SPA auth | ~~Sanctum stateful cookie auth on the tenant domain~~ replaced by D9; Passport kept for mobile APIs | 2026-12-20 |
| D5 | Permissions | Keep route-name permissions in DB; SPA routes declare the legacy name | 2026-12-20 |
| D6 | Printables | Stay as Blade + DomPDF, including per-tenant overrides | 2026-12-20 |
| D7 | Runtime config files | Move the `feeses` config to a per-tenant settings table (`certificates` was only read, never written) | 2026-12-20 |
| D8 | API docs | Keep serving the committed OpenAPI file; rewrite docs as PHP attributes together with the API work in Phase 4 | 2026-12-20 |
| D9 | SPA auth (replaces D4) | Plain Laravel session on the school's domain (`web` middleware), no Sanctum stateful setup: the SPA and API share one origin, so the session cookie and CSRF token are enough. Passport stays for the mobile apps | 2026-12-20 |
| D11 | Front-end tooling | TypeScript 6.0 (TypeScript 7 has no API that `vue-tsc` can use yet); npm 11 / Node 24 (npm 10 fails to install vitest 4); `overrides` move two test-only packages past known advisories, so `npm audit` is clean | 2026-12-21 |
| D12 | Side by side | Menu items of modules not rebuilt yet open the classic screens (same sign-in); Phase 6 switches each item to its new page. The classic Tailwind 2 CSS (`public/css/tailwind.css`) is kept as built and no longer rebuilt | 2026-12-21 |
| D13 | Forms | vee-validate 4 with a small zod 4 adapter in `lib/form.ts` (the official `@vee-validate/zod` supports zod 3 only); server 422 messages show under the same fields | 2026-12-21 |
| D14 | Removing old screens (Phase 7) | Muhammad: an old screen is removed only after its new screen exists, does everything the old one did, and is tested. Any old screen without a new one is built first, then removed. Checked screen by screen with the list in 7.0 | 2026-12-21 |
| D15 | GR number | Muhammad: set once at admission (class prefix + section + the number typed, as today) and kept when the class or section changes later; duplicates are refused on the full GR number | 2026-12-21 |
| D19 | Academic setup | Following D15, a new class GR prefix or section short name is used for new admissions only; the classic class edit rewrote every student's GR number. Classes and sections share one page. Section short names are unique within a class; a section with students cannot move to another class. New academic sessions may not overlap an existing one (the classic screen only refused exact duplicates). Exam grade ranges may not overlap, and gaps are shown as a warning | 2026-12-21 |
| D20 | Attendance and timetable | Attendance cannot be taken for a future day; students' attendance stays closed on Saturday and Sunday (as before), staff attendance is open every day. The attendance message goes only to those marked present, matching its wording. One person's leaves cannot overlap. Timetable periods: the subject must belong to the class, and a section's or a teacher's periods on one day cannot overlap. Times are stored as before ("8:00 AM") so the classic screen keeps working | 2026-12-21 |
| D21 | Exams | Kept from the classic screen: one exam of each kind ("Assessment Test", "Exam") per session, and only active exams take marks. New: the dates must fall inside the session; the description is optional. Muhammad confirmed on 21 Dec: keep one exam of each kind per session. | 2026-12-21 |
| D22 | Marks | Students on a marks sheet are the class list of the exam's session (the classic screens used the session a student was admitted in, so older students were missing). Marks cannot be above a part's maximum. A student needs marks (or "absent") for every part; clearing all parts removes that student's marks for the subject. Remarks can be written only for students who have marks | 2026-12-21 |
| D23 | Printable documents | Reports, result cards and other print-outs keep the school's print templates (`resources/views/admin/printable`, including a school's own versions), opened from the new UI as links under `/print/...`. Their numbers and layout stay exactly as today; they are not part of the Phase 7 removal. A new look for print-outs can come later as its own piece of work | 2026-12-21 |
| D24 | Quizzes | Students are the class list of the quiz's session (and its section, when set); the classic screen used the admission session. A quiz's date must be in the session. Once marks are entered the class cannot change and the total cannot drop below a mark already given. Clearing a student's mark removes it | 2026-12-21 |
| D25 | Fee payments | A payment is checked on the server: more than 0, not more than what is payable on the payment day (net amount, plus the late fee after the due date), and not in the future. A part payment is allowed and the rest becomes arrears on the next invoice, as before. A payment can be removed only while no newer invoice of the student exists, because the newer one already carries its balance | 2026-12-21 |
| D26 | Making invoices | One set of rules on the server (`App\\Services\\Fees\\InvoiceCreator`) for one student, a class and a family, the same as the classic bulk invoice (arrears, one-time fees, discount per month). The classic one-student form worked out the amounts in the browser; the new one asks the server, so what is shown is what is saved. Students who cannot get an invoice are listed with the reason instead of being skipped silently | 2026-12-21 |
| D27 | Changing fees | An invoice's total is always the sum of its lines and its net is the total less the discount; a month already on another invoice of the student is refused, and so is a discount above the total. A payment already recorded stays as it is. A student's monthly fee: total is tuition plus the other fees that are on, net is that less the discount; it applies to invoices made from then on | 2026-12-21 |
| D28 | Default fees (fee scenario) | Kept in the school's own settings in the same shape the classic screen saves, so both screens agree. "Save for new students" sets what the admission form starts with (the new form now does too, as the classic one did). "Give to all students" replaces every studying student's tuition, late fee and other fees now, keeps each student's discount and does not change the defaults, as the classic "Apply to all students" did; the new screen asks first and says how many students it changes. Fee reports and bulk prints reuse the classic reports and print layouts (D23) | 2026-12-21 |
| D29 | Expenses, stock and vouchers | Expense kinds stay Salary, Bills, Maintenance and Others, saved as the classic form saves them and matched without regard to case. A voucher's total is worked out on the server as the sum of quantity × rate (the classic form worked it out in the browser); saving adds each line to the item's stock and changing a voucher first takes the old lines back out, exactly as before, now in one transaction. The same item cannot be on a voucher twice. Stock can still be corrected by hand on the item. An item shows as low at or below its reorder level. The classic summary's print button is not carried over; the summary shows on the Expenses page and the browser can print it | 2026-12-21 |
| D30 | Library and notice board | Books keep the classic fields (title, author, edition, publisher, notes, copies, price of one). A notice needs a last day of today or later (the classic form took any date); notices that are up come first, ending soonest on top, and ended ones are kept on their own tab. As before there is no edit for a notice: take it down and put up a new one. Taking one down asks first, since it also goes from the dashboard and the guardian app | 2026-12-21 |
| D31 | Messages and notifications | The new Messages screen sends the way the classic "Messages" screen does (each person's own details filled in, by the SMS and email settings of the school), with a count and a sample before sending and a question before it goes. A student's message goes to the guardian; only studying students are messaged, and people with no phone or email are left out and counted. Sending is refused while no channel is on. The message log shows each SMS and email with whether it went; the older SMS history is read-only. Notifications show only the signed-in user's own (the classic page listed everyone's) and can be marked as read. The classic SMS screen stays in the menu as "SMS (classic)" for now (see B38) | 2026-12-21 |
| D32 | Promotions and seats | Promotions move a class's studying students into another session, each into the section chosen for them (the next class by default, or the same class to repeat), and record it in the session history, as before. Following D15 the GR number stays as it is (the classic screen rewrote it from the new class's prefix). A student already in the new session is not moved twice, sessions must be ones the user may use, and the screen asks before moving. The seats page counts exactly as the classic printed report and keeps its print-out | 2026-12-21 |
| D33 | Users and roles | A sign-in belongs to one teacher or employee without one, has one role and the sessions it may open; it now opens the newest of those first (the classic form left the first session empty on a new sign-in). The Developer role can no longer be given from these screens, the developer account is not listed, nobody can switch off their own sign-in, and a password is changed only with the update-password permission (all checked on the server now). Roles get what each ticked permission needs, as before; only permissions of modules the school has on can be given (developers: all), and only a developer may copy one role's permissions to every role (the classic screen did not check this on the server) | 2026-12-21 |
| D34 | System settings | One screen with tabs: school details and logo, print-out options, connections (email, SMS, WhatsApp), alerts, modules, and the plan with the app's bills. Saved passwords, API tokens and secrets are never sent to the browser; the form only says one is saved, and a field left empty keeps it (the classic screen put them back into the page). The SMS sender name must be 3 to 11 characters with no spaces, as the SMS company needs. Switching a module off takes its permissions from every role except Developer, as before, and the screen now says so and asks first. The plan (students allowed, validity, SMS left) stays read only | 2026-12-21 |
| D35 | Guardian and TMS apps | The mobile endpoints keep their paths and answer shapes (old builds of the apps keep working), but a guardian now sees only their own children: another family's student answers 404 like one that does not exist, and `guardian_id` on POST /guardian/students is optional and must be the guardian's own. Sign-out no longer needs a `token` field. TMS sync accepts each scan as an object or a JSON string, skips unreadable ones and says how many were saved and skipped. The document is written as spec attributes in `app/OpenApi/Mobile` (`php artisan l5-swagger:generate default`) and shown to developers at `/api/documentation`; the old public `public/api-docs/api-docs.json` is gone | 2026-12-21 |
| D36 | Removing the old screens | Muhammad tries the new UI on his server first; the old screens are removed only after that (7.1, 7.2). The classic SMS screen is retired (Messages replaces it, B38). "Log in as user" comes back in the new UI for anyone whose role has that permission (B44). The master branch gets no further fixes for now (B39, B41, B44, B45 stay on this branch) | 2026-12-21 |
| D37 | Default interface | Muhammad: make the new interface the default but delete no files. `/`, sign-in and reset links go to `/app`; the classic screens remain reachable by their own addresses until he decides on 7.2 | 2026-12-21 |
| D38 | Performance reports | Muhammad: reports on students first, then teachers and staff, in three stages: (1) the missing data, (2) student reports, (3) staff reports. Teachers rate each student once a month, 1 to 5, on participation, homework, behaviour, effort and punctuality (every point or none, one review per student per month). Automatic remarks come from built-in rules, not AI. A new quiz names its subject when its class has subjects; older quizzes may have none and can be given one. Staff reports use recorded figures and an appraisal from 1 to 5; nobody appraises themselves. A teacher's results are compared with the same classes in other subjects, so nobody is marked down for a weak class. Permissions `student-reviews.make`, `student-performance.index`, `staff-appraisals.make` and `staff-performance.index`, by role as with marks entry | 2026-12-29 |
| D39 | List filters | Muhammad: each list shows its two or three most used filters; the rest show under the first row, in the same form, when "More filters" is pressed (no side drawer, Muhammad 29 Dec). While they are hidden, each one that is on has a tag with an X. Students and fee invoices first, then guardians, staff and quizzes, then the other lists. The invoice status "Paid in full" no longer includes part payments, which have their own "Part paid". Printing a class's invoices follows the list's filters. Fee filters on the student list need `fee.index` | 2026-12-29 |
| D40 | Bulk entry | Muhammad: build all five steps, with the recommended option for each question. One shared grid (`components/grid`): Enter and arrow keys, paste from Excel, mistakes shown on their cells, only changed cells sent, unsaved entries kept in the browser for 7 days. An empty cell is never saved as 0. A save is all or nothing, and is refused when someone else changed one of the same cells meanwhile (`App\Support\GridChanges`). An import file with any mistake is refused whole. The fee collection sheet takes cash and bank | 2026-12-29 |
| D18 | Certificate editor | A small built-in editor (bold, italic, underline, alignment, lists, undo) that edits the certificate's HTML in place, so tables and styles from the classic CKEditor 4 are kept; no new editor package, since none is on the agreed dependency list. The server cleans the HTML on save and when showing it (scripts, event attributes, javascript: links and frames removed) | 2026-12-21 |
| D17 | Admission enquiries | Called "Admission enquiries" in the new UI ("visitors" in the classic screens and the database). Only the child's and father's names, gender, class wanted, phone and visit date are required; the classic form also required religion, address, place of birth and previous school, which families often don't have on a first visit. The same email may be used on two enquiries (brothers and sisters). Users with only `students.create.visitor` can admit, but only from an enquiry, as before | 2026-12-21 |
| D16 | Student form details | The edit form shows the full GR number and lets it be corrected by hand (still unique). Photos: JPG, PNG or WebP up to 8 MB, shrunk to fit 800 × 800 and saved as JPEG (the classic form refused anything over 100 KB). Fees are set at admission only, as before; later changes stay with the fee screens. Admitting and editing use the `students.add` and `students.edit` permissions | 2026-12-21 |
| D10 | Mobile API docs | The Guardian and TMS docs (old `@OA` comments) are rewritten as spec attributes when those APIs are upgraded in Phase 6 (6.14); until then the committed `api-docs.json` is served | 2026-12-20 |
| Q1 | Can the live server run PHP 8.4? | Yes. VPS with Docker; PHP and Laravel can be upgraded | 2026-12-20 |
| Q2 | Are the Guardian and TMS mobile apps in use? | Needed, but not in use today. Upgrade them with the rest; the API contract may be improved (no live clients to break) | 2026-12-20 |
| Q3 | OK to run old and new screens side by side? | Yes, until all modules are compared and complete | 2026-12-20 |
| Q4 | TypeScript or plain JavaScript? | TypeScript (adds `typescript`, `vue-tsc` and type packages as dev dependencies) | 2026-12-20 |
| Q5 | English only, or Urdu too? | English only for now; strings kept in lang files so another language can be added later | 2026-12-20 |
| Q6 | Colour theme OK? | Claude's recommendation: navy from the logo (`#06243E`) + gold accent, see UI_DESIGN.md §2 | 2026-12-20 |

## Phase 0: Audit and plan

| Part | Work | Status |
|---|---|---|
| 0.1 | Audit code, versions, routes, views, packages | ✅ |
| 0.2 | Plan, architecture, UI direction, tracker (`docs/upgrade/`) | ✅ |

## Phase 1: Safety net

| Part | Work | Status |
|---|---|---|
| 1.1 | Dev services: optional MySQL 8.4 + Redis in `docker-compose.yml` (`--profile services`) | ✅ |
| 1.2 | `composer.lock` committed (resolved for PHP 8.0, the current server); `.gitignore` updated | ✅ |
| 1.3 | Test base `tests/TenantTestCase.php`: fresh landlord + demo tenant DB per run, every test in a rolled-back transaction, fixed clock (20 Oct 2025), `DemoSchoolSeeder` with a small realistic school | ✅ |
| 1.4 | Smoke tests: login/logout/inactive user/inactive school/central domain; all 62 legacy index pages open for Developer and are refused (403) without permission; 25 profile/edit/print pages open with demo data | ✅ |
| 1.5 | Characterization tests: fee invoices (bulk, arrears, late fee, discount, additional fees, duplicates, collection) and exam results (marks entry, tabulation sheet, average result, award list, transcript). Printed pages are rendered with their own Vue code in jsdom (`tests/js`) and snapshotted in `tests/__snapshots__` | ✅ |
| 1.6 | GitHub Actions CI (`.github/workflows/tests.yml`): PHP 8.0 + MySQL 8.4 + Node 22 | ✅ (runs once the branch can be pushed) |
| 1.7 | Removed `/cmd` route, `app - Copy.js`, `notice_board-with-lifetimesmsapi.blade.php` (no references) | ✅ |

Run the tests: see [TESTING.md](TESTING.md).

### Bugs found in Phase 1

Fixed now (needed for the tests, no behaviour change for users beyond the fix):

| # | Bug | Fix |
|---|---|---|
| B1 | `PermissionsSeeder` read `config('DefaultPermissions')`, so seeding a new school failed with "There is no permission named dashboard.timeline" | Reads `config('permission.default_permissions')` |
| B2 | Quizzes page crashed ("Undefined array key sections") for a school with no classes | Empty sections list by default |
| B3 | 403 page opened `@section('content')` twice (left an output buffer open) and was titled "404 error" | One section, title "403 error" |
| B4 | Tenant migrations `create_jobs_table` / `create_failed_jobs_table` used the same class names as the landlord ones, so both cannot run in one process | Anonymous migration classes |

Open (left as they are, tests record today's behaviour; fixed in the part named):

| # | Bug | Where it shows | Plan |
|---|---|---|---|
| B5 | Bulk invoices add arrears twice to `total_amount` (once in `CreateBulkInvoice`, again in `SaveInvoice`) | Printed invoice: "Total: 12000" but "In words: nine thousand" for 6000 fee + 3000 arrears; also inflates dashboard "pending" and the yearly collection statement | ✅ Fixed on `fix/bulk-invoice-total` (from master) and cherry-picked here. Invoices created before the fix keep their old total |
| B6 | Bulk invoice total is `student total × months`, so a one-time fee (e.g. Admission) is counted once per month in the total, while the detail line counts it once | Invoice total higher than its lines; the net ("payable" on the fee voucher) was too high as well | ✅ Fixed with B5: bulk and group invoices use the same rules as the single invoice form. Old invoices: `php artisan fees:check-invoice-totals` (report) / `--fix` (repair unpaid) / `--include-paid` |
| B7 | Single invoice (`POST fee/create/{id}`) saves the totals sent by the browser without recalculating | Anyone editing the form request can change amounts | ✅ 29 Dec: new UI since 6.9b; the classic form's create and edit now work out arrears, total and net on the server too |
| B8 | Landlord webhook `POST /api/client/create|update` has no authentication, and stores settings under `systemInfo` while the app reads `system_info` | New schools created by the webhook start without their settings | ✅ 3.9 |
| B9 | Route `users/login/{id}` ("log in as user") has no name of its own, so its permission is the generic `users` | Roles screen | ✅ D36: `users.login.as` |
| B10 | Four fee routes have a trailing space in their URI (`fee/create `, `fee/collect `, `fee/update `, `fee/invoice/{id} `) | Works today, fragile | ✅ Phase 2 |
| B11 | Login rule `password max:12` blocks longer passwords | Login | ✅ Phase 4 |
| B12 | `.env.example` contains a real-looking `APP_KEY` | Setup | ✅ Phase 2 |

## Phase 2: Laravel 9 and 10

| Part | Work | Status |
|---|---|---|
| 2.1 | Laravel 9.52: built-in CORS (fruitcake removed), `PreventRequestsDuringMaintenance`, spatie/laravel-ignition, Symfony Mailer (`config/mail.php` moved to the `mailers` format; per-school SMTP in `LoadTenantSystemConfig` updated), Flysystem 3, Passport 11, Sanctum 3, yajra DataTables 10 (`queryBuilder()` → `query()`), dompdf pinned `^2.2`, tenancy 3.8 | ✅ |
| 2.2 | Laravel 10.50 on PHP 8.2: PHPUnit 10, ignition 2, collision 7, Kernel `$middlewareAliases`, tenancy 3.10, Docker image `php:8.2-apache`, CI on PHP 8.2 | ✅ |
| 2.3 | New tests: AJAX DataTables lists (11 lists), file upload + serving, password-reset email; `route:list`, `view:cache`, `config:cache` all pass; 38 tests green | ✅ |
| 2.4 | Tidy: trailing spaces removed from 5 fee route URIs (B10), `APP_KEY` emptied in `.env.example` (B12) | ✅ |

Not for production on its own: Laravel 10 is out of security support and `composer audit` lists advisories
for laravel/framework 10, dompdf 2, carbon 2 and symfony/psr-http-message-bridge. They are cleared by
Phase 3 (Laravel 13, dompdf 3). Deploy after Phase 3.

### Bugs found in Phase 2

| # | Bug | Status |
|---|---|---|
| B13 | `array_merge_recursive_distinct()` (used for school settings) only existed in a development package (flare client), so it was missing on a server installed with `composer install --no-dev` | ✅ Defined in `app/helpers.php` (also on `fix/bulk-invoice-total`) |
| B14 | SMS sending called `array_pluck()`, removed from Laravel in version 6, so "send SMS" crashed | ✅ `Arr::pluck()` (also on `fix/bulk-invoice-total`) |
| B15 | School logo is saved on the `public` disk but `system-setting/logo` reads the default disk | ✅ B45 (`SchoolLogo`) |
| B16 | Passport tables (`oauth_*`) exist only in the landlord database, so Guardian/TMS app login cannot create tokens inside a school | ✅ 3.5 |

## Phase 3: Laravel 11, 12, 13

| Part | Work | Status |
|---|---|---|
| 3.1 | Laravel 11 + slim app structure: `bootstrap/app.php` (routing for central domains then schools, middleware aliases, exception rendering), `bootstrap/providers.php`; removed HTTP/Console kernels, exception handler, Route/Auth/Event/Broadcast providers and 5 empty middleware; new `public/index.php` and `artisan` | ✅ |
| 3.2 | Laravel 12; dompdf 3 (needed for 12); spatie/laravel-ignition removed (Laravel's own error page) | ✅ |
| 3.3 | Laravel 13.48 (PHP ^8.3; Docker `php:8.4-apache`, CI PHP 8.4); PHPUnit 12, tinker 3, debugbar 4, DataTables 13 | ✅ |
| 3.4 | spatie/laravel-permission 6 → 8 (config keys added; no custom models/contracts affected) | ✅ |
| 3.5 | Passport 13 for Guardian/TMS: Passport tables now in each school DB (B16), keys loaded from the app's storage, `tenants:passport-clients` command + seeder, middleware aliases renamed; Sanctum 4 | ✅ |
| 3.6 | barryvdh/laravel-dompdf 3 (system invoice PDF and printables pass) | ✅ |
| 3.7 | API docs: swagger-php 7 no longer reads `@OA` docblocks. The committed spec (`public/api-docs/api-docs.json`) is still served; docs are rewritten as PHP attributes with the API in Phase 4 (D8) | ⏸ moved to 4.5 |
| 3.8 | larapack/config-writer removed: fee scenario saved per school in `tenant_settings` (`App\Support\TenantSettings`), imported from today's `config/feeses.php` | ✅ |
| 3.9 | Landlord webhook: shared-secret header (`X-Aligarh-Webhook-Secret`), closed when no secret is set; settings saved as `system_info`; updates no longer reset a school's saved settings (B8, B17); landlord migration moves old `systemInfo` | ✅ |
| 3.10 | Laravel Mix removal and Vite: moved to Phase 5.1, together with the new front end | ⏸ moved to 5.1 |
| 3.11 | Deploy guide [DEPLOY.md](DEPLOY.md); `composer audit`: no advisories; `php artisan optimize` passes; 49 tests green | ✅ |

### Bugs found in Phase 3

| # | Bug | Status |
|---|---|---|
| B17 | Webhook updates merged the default settings over the school's saved settings, so every Invoice Ninja update reset what the school had changed in System Settings | ✅ 3.9 |
| B18 | `config/app.php` registered the Debugbar provider by hand, so a server installed without dev packages crashed | ✅ removed with the slim app structure (packages are auto-discovered) |

## Phase 4: API layer for the SPA

| Part | Work | Status |
|---|---|---|
| 4.1 | `/app` SPA shell route and view (loads Vite only once a build exists); `/spa-api/v1` routes with session + CSRF (D9); JSON for every error on `/spa-api/*` | ✅ |
| 4.2 | `EnsurePermission` middleware (`permission.route:<legacy name>`, any of several) on `App\Support\Permissions` + tests | ✅ |
| 4.3 | Auth API: login (name or email, staff only, rate limited), logout, forgot/reset password, `GET /me`, switch session, change password; B11 fixed on the legacy login, mobile logins and the users screen | ✅ |
| 4.4 | `ListQuery` (search/sort/filter/paginate), `Dates`, `Money` + tests | ✅ |
| 4.5 | OpenAPI for the SPA API as spec attributes (`l5-swagger:generate spa`), with a test that every route is documented. Mobile API docs moved to 6.14 (D10) | ✅ |

## Phase 5: Front-end foundation

| Part | Work | Status |
|---|---|---|
| 5.1 | Vite + Vue 3 + TypeScript bootstrap (Mix, webpack and the old npm packages removed), Tailwind 4 tokens checked for WCAG AA, Inter, light/dark/device theme (D11, D12) | ✅ |
| 5.2 | UI kit on Reka UI + cva: Button, Input, Textarea, Label, Checkbox, Switch, Select, Combobox, Dialog, Sheet, DropdownMenu, Tabs, Badge, Alert, Card, Tooltip, Avatar, Skeleton, Separator | ✅ |
| 5.3 | App shell: grouped sidebar (permission aware, collapsible, drawer on phones), topbar, session switcher, `Ctrl+K` page search, breadcrumbs, toasts, skip link | ✅ |
| 5.4 | HTTP client (CSRF, 419 retry, 401 → sign-in, one error shape), auth store, router guards, page titles, sign-in / forgotten / reset password pages, My account (password), 403/404 pages, dashboard placeholder | ✅ |
| 5.5 | DataTable (server paging/sort/search, cards on phones, empty/error/loading) + `useTable` (address-bar state, debounce, stale answers ignored), FilterBar, FormField, `useServerForm` (D13), MoneyInput, DateInput, ConfirmDialog (`useConfirm`) | ✅ |
| 5.6 | i18n from `resources/lang` | ⏸ English only (Q5); `vue-i18n` is not in the agreed package list. Screen text stays in the components until a second language is wanted |
| 5.7 | Vitest + jsdom setup; 35 tests for lib, guards, auth store, useTable, kit, DataTable, sign-in page; CI job (Node 24): audit, type check, tests, build | ✅ |

## Phase 6: Module by module redesign

Each part: review old pages → tests → API → Vue pages → tests → review → commit.

| Part | Module | Legacy pages | API | UI | Tests | Status |
|---|---|---|---|---|---|---|
| 6.1 | Login, password reset, user settings, session switch | `login`, `auth/passwords/*`, `user_settings` | ✅ | ✅ | ✅ | ✅ |
| 6.2 | Dashboard | `dashboard` | ✅ | ✅ | ✅ | ✅ |
| 6.3 | Academic setup: classes, sections, subjects, academic sessions, exam grades | `classes`, `edit_class`, `sections`, `edit_section`, `subjects`, `edit_subject`, `academic_sessions`, `exam_grades` | ✅ | ✅ | ✅ | ✅ |
| 6.4 | Students, guardians, admission enquiries | `students`, `edit_student`, `student_profile(V2)`, `parent_interview`, `student_certificate`, `guardian`, `edit_guardian`, `guardian_profile`, `visitor_students`, `add/edit_visitor_student`, `visitor_student_profile`, ID card | ✅ | ✅ | ✅ | ✅ |
| 6.4a | Students list: session students (by academic_session_history), search, class/section/gender/status filters, sort, table and photo cards (`students.grid`), fee status for fee users, photo through the API, class options lookup | | ✅ | ✅ | ✅ | ✅ |
| 6.4b | Student profile (details, guardian and brothers/sisters, fee breakdown for fee users), recording leaving the school (`students.leave`), fee invoices with fee voucher/invoice links, printable admission form | | ✅ | ✅ | ✅ | ✅ |
| 6.4b-2 | Certificates: start from the school's transfer or character certificate filled in for the student (or a blank page), edit, save and print; parent interview with the school's questions (Montessori questions follow the child's gender), save and print | | ✅ | ✅ | ✅ | ✅ |
| 6.4c | Admit and edit a student: one form for both, guardian search and "add guardian" dialog, class/section with the full GR number shown before saving, fees with other fees and the monthly total, photo, school capacity warning, unsaved-changes check | | ✅ | ✅ | ✅ | ✅ |
| 6.4d | Guardians: list with search and "with a child studying" filter, profile with children and the family's monthly fee total, invoices of all children, add and edit dialog, "Admit a child" with the guardian filled in | | ✅ | ✅ | ✅ | ✅ |
| 6.4e | Admission enquiries: list (not admitted yet first), details page, record/edit dialog, delete with a check, and "Admit" that opens the admission form filled in from the enquiry and links the two | | ✅ | ✅ | ✅ | ✅ |
| 6.4f | Student ID card: front and back at bank-card size in the school colours, QR code and GR barcode, print or download a picture | | ✅ | ✅ | ✅ | ✅ |
| 6.5 | Teachers and employees, one set of screens for both: list with search and gender filter, profile (details, login status, and for teachers the classes, sections and subjects they teach), add and edit form with photo; changing the email also changes the login email | `teacher`, `edit_teacher`, `teacher_profile(V2)`, `employee`, `edit_employee`, `employee_profile` | ✅ | ✅ | ✅ | ✅ |
| 6.6 | Attendance and leave: one screen for students (class and section), teachers and employees with Present / Absent / Leave per person, "mark everyone present", undo and save only what changed; month sheet with P/A/L per day, totals and print; leave list with filters (who, today, coming up, over), add/edit dialog and remove. New rules: no attendance for future days; one person's leaves cannot overlap | `students_attendance`, `teachers_attendance`, `employees_attendance`, `attendance_leave`, `edit_attendance_leave` | ✅ | ✅ | ✅ | ✅ |
| 6.7 | Timetable by class (each section its own week, Monday to Saturday plus Sunday when used) and by teacher across classes; add, change and remove periods in a dialog that suggests the next start time and fills in the subject's usual teacher; print. New rules (D20): the subject must be one of the class's subjects, and a section's or a teacher's periods on one day cannot overlap | `routines`, `edit_routine` | ✅ | ✅ | ✅ | ✅ |
| 6.8 | Exams, results, quizzes, exam reports | `exam`, `edit_exam`, `manage_result`, `bulk_make_result`, `make_transcript`, `quiz`, `edit_quiz`, quiz results, `exam_report` | ✅ | ✅ | ✅ | ✅ |
| 6.8a | Exams: list with "coming up / going on / over", add and edit dialog (kind, dates, active), only the kinds not used yet are offered | `exam`, `edit_exam` | ✅ | ✅ | ✅ | ✅ |
| 6.8b | Results: pick exam and class, see each subject with how many students have marks; marks sheet with editable mark parts, absent per part, Enter moves down, totals, checks against each part's maximum, unsaved-changes guard; remarks for each student with total and percentage. One sheet replaces both classic screens (one subject, and bulk) | `manage_result`, `bulk_make_result`, `make_transcript` | ✅ | ✅ | ✅ | ✅ |
| 6.8c | Exam reports page: tabulation sheet, award list, average result, result card and result cards for a class, each opening ready to print in a new tab. Tested to read exactly like the classic reports with marks entered on the new sheet | `exam_report` and the printable report views | ✅ | ✅ | ✅ | ✅ |
| 6.8d | Quizzes: list with search and class filter, add/edit dialog (class, section or whole class, teacher, total), delete with a check; marks page with absent, Enter moves down and checks against the total | `quiz`, `edit_quiz`, quiz results | ✅ | ✅ | ✅ | ✅ |
| 6.9 | Fees: invoices, collection, fee vouchers, group invoices, fee scenario, fee reports | `fee`, `fee/*`, `fee_scenario`, `fee_collection_report` | ✅ | ✅ | ✅ | ✅ |
| 6.9a | Fee invoices: list with search and filters (not paid, overdue, paid, class), invoice page with charges, what is payable before and after the due date, fee voucher and receipt print-outs, record a payment (amount starts at what is payable on the day), remove a payment made by mistake. The menu still opens the classic fee screen until creating invoices is rebuilt | `fee` (list, collect), `view_chalan`, `view_invoice` | ✅ | ✅ | ✅ | ✅ |
| 6.9b | Making invoices: one student (pick months as chips, already-invoiced months shown and locked, live amounts from the server, optional tuition and discount change), and invoices for many (a class or a family) with the list of who was made and who was skipped and why. Tested to give exactly the same invoices, lines, months and one-time fee changes as the classic screen | `fee` (create, bulk, group) | ✅ | ✅ | ✅ | ✅ |
| 6.9c | Changing fees: edit an invoice (dates, months, lines, discount, late fee) with the totals shown as you type, and change a student's monthly fee and other fees from the student page | `fee` (edit invoice, update) | ✅ | ✅ | ✅ | ✅ |
| 6.9d | Fee reports (receipts, daily collection, unpaid fees, yearly collection, students with a discount) opened in a new tab from one page; default fees page; print a class's invoices from the invoice list and a family fee voucher from the guardian page. Tested to print exactly what the classic screens print. The Fees, Fee reports and Default fees menu items now open the new screens; the dashboard shortcuts open the new screens too | `fee_collection_report`, `fee_scenario`, `fee` (bulk print, group fee voucher) | ✅ | ✅ | ✅ | ✅ |
| 6.10 | Finance and inventory: expenses (list, filters, total, summary by kind for a period), vendors, stock items (low stock filter) and purchase vouchers (lines editor, total, stock updated on save). Tested to change stock exactly as the classic screens do. The four menu items now open the new screens | `expense`, `edit_expense`, `vendor`, `edit_vendor`, `item`, `edit_item`, `voucher`, `edit_voucher`, `voucher_detail` | ✅ | ✅ | ✅ | ✅ |
| 6.11 | Library (list with copies in all, add and edit books) and notice board (up now and ended tabs, put up, take down). The Books and Notice board menu items and the dashboard links now open the new screens | `library`, `edit_book`, `notice_board` | ✅ | ✅ | ✅ | ✅ |
| 6.12 | Communication: messages (to a class's families, one student's family, guardians, teachers or employees, with fill-in details, a count and a sample), message log (sent or not, with the reason) and older SMS history, and my notifications. The menu items now open the new screens; the classic SMS screen stays as "SMS (classic)" | `sms_notifications`, `notifications`, `msg_logs`, `logs` | ✅ | ✅ | ✅ | ✅ |
| 6.13 | Administration: users, roles, system settings, module permissions, promotions, seats report | `users`, `edit_user`, `roles`, `edit_role`, `system_setting`, `system_setting_module_permissions`, `student_migrations`, seats report | ✅ | ✅ | ✅ | ✅ |
| 6.13a | Promotions (pick sessions and classes, tick students, choose each one's section, move) and seats (table with totals, print-out). The Promotions and Seats menu items now open the new screens | `student_migrations`, seats report | ✅ | ✅ | ✅ | ✅ |
| 6.13b | Users (list with filters, give a sign-in, change role, sessions, on or off and password) and roles (list, add, change permissions by module with search and what each one includes). The Users and Roles menu items now open the new screens | `users`, `edit_user`, `roles`, `edit_role` | ✅ | ✅ | ✅ | ✅ |
| 6.13c | System settings (school details and logo, print-out options, email/SMS/WhatsApp connections, alerts, modules, plan and bills with print). The System settings menu item now opens the new screen | `system-setting`, `system-setting/update`, `notification-settings`, `module-permissions`, `print-invoice-history` | ✅ | ✅ | ✅ | ✅ |
| 6.14 | Guardian and TMS mobile APIs: every endpoint tested, other families' records closed off, crashes fixed, documented as spec attributes (D10, D35) | `api/guardian/*`, `api/tms/*` | ✅ | – | ✅ | ✅ |

### Phase 6 findings

| # | Found | Where | Status |
|---|---|---|---|
| B19 | Fee chart "pending" was `total − paid` by invoice date: it ignored discounts, went below zero in months when arrears were paid, and counted money in the invoice month, not the month it was paid | Dashboard | ✅ 6.2: collected by payment date, billed by invoice month after discount, outstanding from each student's latest invoice |
| B20 | Attendance trend counted every attendance row, absent ones included, so it showed how often attendance was taken, not how many came | Dashboard | ✅ 6.2: share present of the days marked |
| B21 | Expense chart only knew Salary, Utilities, Maintenance and Others, but the expense form offers "Bills", so bills never appeared | Dashboard | ✅ 6.2: every type used is shown |
| B22 | Notice timeline showed any 5 notices, expired ones included, in no set order | Dashboard | ✅ 6.2: running notices, soonest end first |
| B23 | Phase 4's account API let any user switch session or change password; the legacy screen needs `user-settings.change.session` and `user-settings.password.update` | SPA API | ✅ 6.1 |
| B24 | Changing a student's class wrote the new class into the session the student was admitted in, not the session being worked in; the classic edit also added the class prefix to the GR number again | Legacy student edit | ✅ new API (6.4c) |
| B25 | The GR uniqueness check compared the typed number with stored full GR numbers, so duplicates were never caught | Legacy admission | ✅ new API (6.4c) |
| B29 | Subjects had no teacher relation in the model, so the subject teacher could not be loaded with it | Legacy model | ✅ 6.3 |
| B28 | A school's module list holds the main permissions only (e.g. "Students Edit"), so the parts they depend on (`students.edit.post`, `fee.create.store`) and the ID card (`students.card`, not in the list at all) were refused to every user except developers: saving a student edit, creating an invoice and printing an ID card returned "permission denied". Now the parts of an allowed permission are allowed too, saving module settings no longer strips them from roles, and "Students ID Card" is in the module list. Worth checking on the live server whether schools saw this | Legacy permissions | ✅ upgrade branch (6.4f); for master on `fix/module-dependency-permissions` |
| B27 | Certificates were saved and shown as raw HTML, so a script pasted into one would run for every user who opened it | Legacy certificates | ✅ new API (6.4b-2) |
| B30 | Teachers and employees linked to their login through columns that do not exist (`userable_type`, `userable_id`), so saving a teacher or employee with a login in the classic edit failed. The models now use `user_type` and `foreign_id`, which is how logins are stored. Worth checking on master too | Legacy models | ✅ upgrade branch (6.5) |
| B31 | The attendance message ("your child was marked present today") was sent to the family of every student on first marking, absent ones too. The new screens send it only for present. The classic teacher screen also never updated the leave link when a mark was changed | Legacy attendance | ✅ new API (6.6) |
| B32 | The classic timetable saved Thursday as "Thrusday". A migration corrects saved periods and the classic screen now writes "Thursday" | Legacy timetable | ✅ upgrade branch (6.7) |
| B33 | Deleting a quiz on the classic screen sent the user to the Leave page afterwards | Legacy quizzes | ✅ new UI (6.8d) |
| B34 | The dashboard's shortcuts and figures still opened the classic screens (attendance, fees, enquiries, teachers, employees, guardians, classes) after the new ones were built | New UI dashboard | ✅ new UI (6.9d) |
| B35 | A new admission in the new UI started with empty fees instead of the school's default fees, as the classic form does | New UI admission form | ✅ new UI (6.9d) |
| B36 | The Notifications menu item needed a permission that does not exist, so nobody saw it in the new layout | New UI menu | ✅ new UI (6.12) |
| B37 | Messages to a class also went to the families of students who had left | Legacy messages | ✅ new UI (6.12) |
| B38 | The classic SMS screen never sends: its SMS provider call is switched off in the code and always answers "no recipient left", so every send fails. Sending SMS works through Messages instead (when SMS is on in System settings) | Legacy SMS screen | ✅ retired (D36): send screen, its routes and menu links removed; SMS goes out through Messages |
| B39 | The classic user and role screens let anyone who could edit them give the Developer role or copy permissions to every role, because only the page hid those choices | Legacy users and roles | ✅ new UI (6.13b) |
| B40 | The permission seeders turned the new print pages (`print.*` routes) into permissions of their own, so they were given to the Developer and Admin roles and would have shown up as extra permissions. They now skip `print.*` like `spa.*`; the update seeder removes any already made | Seeders (this branch only) | ✅ 6.13c |
| B41 | Any signed-in guardian could read any student's attendance, fees, exams, quizzes, profile and photo, and any family's list of children, by changing the id in the request | Guardian app API (also on master) | ✅ 6.14 (this branch); master needs its own fix |
| B42 | Guardian app errors: the student profile failed with a server error for a child with no invoice or no attendance yet, photos never loaded on Linux (a Windows path was built), sign-out asked for a `token` field, and the home screen failed when a photo file was missing | Guardian app API | ✅ 6.14 |
| B43 | TMS: `type` was checked with an unanchored pattern, so a value like `xstudentx` reached the database and caused a server error; one unreadable item in an offline sync failed the whole sync | TMS API | ✅ 6.14 |
| B44 | "Log in as user" on the classic users screen lets anyone with that permission (Admin by default) sign in as any user, the developer account included, with no way back and no record | Legacy users screen (also on master) | ✅ this branch: the classic link no longer reaches the developer account; "Log in as" in the new UI for roles with `users.login.as`, with a way back (D36) |
| B45 | The school logo never showed: it is saved on the public disk but the logo address read the private disk, so it always answered 404 (old printouts fell back to the stock logo; the new UI showed none) | Logo route (also on master) | ✅ 7.0 (this branch) |
| B26 | The new list and profile showed Edit only for `students.edit.post`, which is not on the list of permissions a school can use, so Edit was hidden | SPA (6.4a/b) | ✅ 6.4c |
| B46 | Every confirm dialog in the new UI answered "no" to its own confirm button (reka's AlertDialogAction closes the dialog before the click handler, and closing counted as cancel), so **Leave** on an unsaved form, and Delete/Send confirmations, did nothing | New UI (all confirms) | ✅ 26 Dec |
| B47 | The academic session menu showed the sessions as a row of narrow columns: the topbar's `hidden sm:flex` fell through to the menu panel | New UI topbar | ✅ 26 Dec |
| B48 | TMS app: employee photos were read from `image_dir`, which employees don't have (`img_dir`), so they never came back | TMS API | ✅ 26 Dec |
| B49 | Classic sign-in redirected to any address in the `redirect` field, including other sites (open redirect) | Classic sign-in (also on master) | ✅ 26 Dec |
| B50 | The classic sign-in and the guardian and TMS app sign-ins had no limit on password tries | Sign-in (also on master) | ✅ 26 Dec: 5 a minute per account and address, 30 per address |
| B51 | Classic screens wrote data into scripts with plain `json_encode`/`toJson`, so a name containing `</script>` ran as code for whoever opened the page | Classic screens (also on master) | ✅ 26 Dec: 106 places escaped |
| B52 | `public/favicon.ico` was an empty file; uploads kept the browser's file name extension; PHP's 2 MB default dropped photos the app allows up to 8 MB; the logo was limited to 100 KB | Files | ✅ 26 Dec (file store) |

## Phase 7: Cutover and clean-up

| Part | Work | Status |
|---|---|---|
| 7.0 | Before removing anything: list every legacy route and view, map each to its new page and test (D14), build what is missing, then remove only the screens that are covered. Map: `docs/upgrade/LEGACY_MAP.md` (201 routes: 190 covered, 10 kept, 1 dead); `LegacyRouteMapTest` keeps it complete. Built the one missing piece ("Log in as", D36) and retired the classic SMS screen (B38) | ✅ |
| 7.1 | The new interface is the default: `/` opens `/app`, the sign-in page and password reset links open the new ones, signed-in and signed-out redirects go to `/app` and `/app/login`. The classic screens and their files stay and still open by their own addresses (e.g. `/dashboard`), as Muhammad asked (D37) | ✅ |
| 7.2 | Delete legacy admin views, `public/src` (Vue 2, jQuery, font-awesome), `resources/assets`, `public/css/tailwind.css`, yajra datatables | ⬜ not now: Muhammad keeps the classic files (D37) |
| 7.3 | Performance pass (bundle size, N+1 queries, indexes) and accessibility audit. Done: 16 indexes on the busiest school tables (students, invoices, attendance, results; migration skips any a school already has), seats report from 9 queries per section to 9 in all, grey text contrast raised to WCAG AA, reduced-motion support. Bundle checked: chart.js only on the dashboard and already trimmed | ✅ |
| 7.4 | Update `readme.md`, `.github/copilot-instructions.md`, deploy guide (PHP 8.4, `npm run build`, migrations for all tenants, permission update, cache clear). Done for the state after 7.3; to be touched again when 7.1/7.2 remove the classic screens | ✅ |

## Change log

| Date | Part | Note |
|---|---|---|
| 2026-12-20 | 0.1, 0.2 | Audit done, plan written. |
| 2026-12-20 | 0 | Reviewed by Muhammad; answers to Q1–Q6 recorded. |
| 2026-12-20 | 1 | Safety net built: 29 tests (153 assertions) green on Laravel 8.83; 4 small bugs fixed, 8 recorded. Reviewed and committed. |
| 2026-12-20 | B5, B6 | Hotfix branch `fix/bulk-invoice-total` from master; tests updated (printed total now 9000 = "nine thousand"). |
| 2026-12-20 | fix | `fees:check-invoice-totals` added on `fix/bulk-invoice-total` and here, with tests. |
| 2026-12-20 | 2 | Laravel 9 then 10 on PHP 8.2; 38 tests green; 2 bugs fixed (B13, B14), 2 recorded. Reviewed and committed; B13/B14 also on `fix/bulk-invoice-total`. |
| 2026-12-20 | 3 | Laravel 11 → 12 → 13 with the slim app structure; Passport 13 per school, permission 8, dompdf 3; config-writer replaced; webhook secured; 49 tests green; no advisories. Reviewed and committed. |
| 2026-12-20 | 4 | SPA API base: session login and account endpoints, permission middleware, list helper, money/date format, OpenAPI for the SPA API; B11 fixed; 96 tests green. Reviewed and committed. |
| 2026-12-21 | 4 | Committed (fc4d4bd). |
| 2026-12-21 | 5 | Front-end foundation: Vite 8 + Vue 3.5 + TS 6 app at `/app` with the agreed packages, design tokens, UI kit, app shell, sign-in and account pages, DataTable and forms; 35 front-end tests and 96 PHP tests green; build and `npm audit` clean. |
| 2026-12-21 | 5 | Committed (abae443) and pushed. |
| 2026-12-21 | 6.1, 6.2 | Account parts checked against the legacy user settings (B23 fixed). New dashboard: API with per-part permissions, today's attendance, fees, attendance and expense charts, running notices; B19–B22 fixed. 106 PHP tests and 40 front-end tests green. |
| 2026-12-21 | 6.4a | New students list replaces the classic list and grid; profile, edit and admit still open the classic screens. |
| 2026-12-21 | Docker | Node 24 and npm 11 installed in the app's Docker image (Muhammad: npm runs in the existing container, no separate service); port 5173 for the Vite dev server; see DEPLOY. |
| 2026-12-21 | 6.3 | Academic setup in the new UI: classes and sections on one page with seat bars, subjects with mark parts, exam grade scale with overlap and gap checks, academic sessions for developers. D19, B29. |
| 2026-12-21 | 6.4f | Student ID card in the new UI. Phase 6.4 (students) is complete: every student, guardian and enquiry screen has a tested new page. B28 found and fixed on this branch. |
| 2026-12-21 | 6.4b-2 | Certificates and the parent interview in the new UI. Phase 6.4 (students) is complete: every student screen has a new page. D18, B27. |
| 2026-12-21 | 6.4e | Admission enquiries in the new UI (`/app/enquiries`); the menu item now opens it. Phase 6.4 (students) is complete apart from certificates and the parent interview (6.4b-2). D17. |
| 2026-12-21 | 6.4d | Guardians in the new UI (`/app/guardians`); the menu item now opens it. Student pages link to the new guardian profile. |
| 2026-12-21 | 6.4c | Admit and edit forms in the new UI (`/app/students/new`, `/app/students/{id}/edit`), with photo upload, guardian quick add and the classes lookup now giving the GR prefix parts. D16, B24 to B26. |
| 2026-12-21 | 6.4b | New student profile at `/app/students/{id}`: leaving the school, fee invoices and the printable admission form. Certificates, parent interview, edit and admit still open the classic screens. D15 recorded. |
| 2026-12-21 | 6.5 | Teachers and employees in the new UI (`/app/teachers`, `/app/employees`); both menu items now open it. B30 fixed in the models. |
| 2026-12-21 | 6.6 | Attendance and leave in the new UI (`/app/attendance/students`, `/teachers`, `/employees`, `/leave`); the four menu items now open it. B31. |
| 2026-12-21 | master | `fix/bulk-invoice-total` (B5, B6, check tool, SMS and settings fixes) and `fix/module-dependency-permissions` (B28) merged into master (ef40542). This branch already had all of them. |
| 2026-12-21 | 6.7 | Timetable in the new UI (`/app/timetable`); the menu item now opens it. D20, B32. |
| 2026-12-21 | 6.8a | Exams in the new UI (`/app/exams`); the menu item now opens it. D21. |
| 2026-12-21 | 6.8b | Marks entry and remarks in the new UI (`/app/results`); the Results menu item now opens it. D22. |
| 2026-12-21 | 6.8c | Exam reports in the new UI (`/app/exam-reports`) opening the print templates in a new tab; the menu item now opens it. D23. |
| 2026-12-21 | 6.8d | Quizzes in the new UI (`/app/quizzes`); the menu item now opens it. Phase 6.8 is complete. D24, B33. |
| 2026-12-21 | 6.9a | Fee invoice list and invoice page in the new UI (`/app/fees`), with payments and print-outs. Student invoice links now open the print-outs through `/print/fees`. D25. |
| 2026-12-21 | 6.9b | New invoice and invoices for many in the new UI (`/app/fees/new`, `/app/fees/bulk`); the student pages' "New invoice" opens it. D26. |
| 2026-12-21 | 6.9c | Edit an invoice (`/app/fees/invoices/:id/edit`) and a student's monthly fee (Change on the student page) in the new UI. D27. |
| 2026-12-21 | 6.9d | Fee reports (`/app/fees/reports`), default fees (`/app/fees/default-fees`), class invoice prints and family fee vouchers in the new UI; the Fees menu items now open the new screens. Phase 6.9 is complete. D28, B34, B35. |
| 2026-12-21 | 6.10 | Expenses, vendors, items and vouchers in the new UI (`/app/expenses`, `/app/vendors`, `/app/items`, `/app/vouchers`); the menu items now open them. D29. |
| 2026-12-21 | 6.11 | Library (`/app/library`) and notice board (`/app/notices`) in the new UI; menu items and dashboard links now open them. D30. |
| 2026-12-21 | 6.12 | Messages (`/app/messages`), message log (`/app/messages/log`) and notifications (`/app/notifications`) in the new UI; menu items now open them. D31, B36 to B38. |
| 2026-12-21 | 6.13a | Promotions (`/app/promotions`) and seats (`/app/seats`) in the new UI; menu items now open them. D32. |
| 2026-12-21 | 6.13b | Users (`/app/users`) and roles (`/app/roles`) in the new UI; menu items now open them. D33, B39. |
| 2026-12-21 | 6.13c | System settings (`/app/settings`) in the new UI; the menu item now opens it. D34, B40. |
| 2026-12-21 | 6.14 | Guardian and TMS APIs tested end to end and fixed; mobile API document rewritten as spec attributes. D35, B41 to B43. |
| 2026-12-21 | 7.0 | Map of every old route to the new UI (`LEGACY_MAP.md`) with a test; logo fix. B44, B45. |
| 2026-12-21 | 7.3 | Indexes migration, faster seats report, contrast and reduced motion. D36. |
| 2026-12-21 | 7.0 | "Log in as" in the new UI (`users.login.as`, way back via the bar at the top); classic SMS screen retired. B38, B44. |
| 2026-12-21 | 7.4 | Readme, Copilot instructions and deploy guide brought up to date (Laravel 13, PHP 8.4, Vue 3 app, mobile APIs, permission update step). |
| 2026-12-21 | 7.1 | New interface is the default (`/` → `/app`, sign-in and reset links); classic files kept. D37. |
| 2026-12-26 | fixes | Leave on unsaved forms and every confirm button (B46); session menu redesigned (B47); date and time format setting; one file store for all uploads (`files` table, per-school folders, S3 with `FILES_DISK=s3`, `files:import-legacy`), upload checks and limits; Aligarh crest and favicon; initials avatars from the person's own name; security pass: packages patched (no advisories left), safety headers, sign-in limits, open redirect and script escaping (B48 to B52). |
| 2026-12-29 | Reports 1 | Performance reports, stage 1: quizzes have a subject; teachers' monthly ratings at `/app/student-reviews` (`student_reviews` table). Initials show again for people without a photo (reka-ui 2.12 never shows a fallback with a delay of 0). D38. |
| 2026-12-29 | fixes | Modules could not be saved ("permissions.130 is invalid") when the school's saved list still named retired permissions, e.g. the classic SMS screen's; those are now left out. |
| 2026-12-29 | Reports 2 | Performance reports, stage 2: student, whole class, class, subject, needs attention and attendance reports at `/app/performance`, printed on A4 (a student's report fits one page), with remarks and suggestions from built-in rules (`app/Services/Performance`). Weights and limits per school under System settings, Performance. A subject at or above the "strong" limit stays strong after a drop, and the drop gets its own remark. An exam missed completely is left out of the score and reported as missed; exam % and grade follow the result card (one failed subject is F). Landscape prints no longer end with a blank page, and prints are always light. D38. |
| 2026-12-29 | Reports 3 | Performance reports, stage 3: teacher and employee reports and an overview of each, at `/app/performance`; appraisals (`staff_appraisals` table) from the report or the person's profile. Without an appraisal (or, for a teacher, results) there is no score. Records kept are marks entered after an exam, subjects with a quiz, and monthly ratings of their own class; a part the school does not use is left out. Subjects have only today's teacher, so past sessions show under them. A confirm question now opens above a dialog, not behind it. D38. |
| 2026-12-29 | Fees | B7: the classic single invoice form (create and edit) no longer saves totals sent by the browser. Staff can still change tuition, discount, late fee and, when editing, the lines. B9, B15 and 6.13 were already done and are now marked so. |
| 2026-12-29 | Filters 1 | Dropdowns with search show the whole list when opened (they were filtered by the current choice) and have an X. "More filters" on students (gender, admission dates, age, missing phone or photo, latest fee, discount) and fee invoices (section, fee month, due and paid dates, cash or bank, amount, arrears). `FilterBar` `#more` slot, `lib/filters.ts`, `NumberRangeInput`; rules in `StudentFilters` and `InvoiceFilters`. D39. |
| 2026-12-29 | Filters 2 | "More filters" opens inside the filter form. More filters on guardians, teachers, employees, quizzes, enquiries, leave, expenses, vouchers, items, books, vendors and users; dates on the message log; subjects by teacher, with or without exams, and for every class. Vouchers offered only the first 100 vendors and items; now all. |
| 2026-12-29 | Bulk 1 | Every subject's marks of a class on one sheet at `/app/results/{exam}/classes/{class}`, opened from Results ("Enter all subjects"). A for absent; marks cannot be above the maximum; a student has every part of a subject or none. Same rules as the one-subject sheet, now shared in `App\Services\Exams\ExamMarks`. D40. |
| 2026-12-29 | Bulk 2 | Fee collection sheet at `/app/fees/collect` ("Collect fees" on the Fees page): scan or type invoice numbers (the voucher's barcode is the invoice number), paste a list from Excel, or open a class's unpaid invoices. One day and cash or bank for the sheet, changeable per row; F for the full amount. Same limits as a single payment (`App\Services\Fees\Payments`), and an invoice whose balance a newer one carries is not collected. Two people paying the same invoice at once can no longer both be recorded. D40. |
| 2026-12-29 | Bulk 3 | Import students with their guardians from Excel at `/app/students/import` ("Import" on the Students page): template, upload (.xlsx or .csv, up to 1,000 rows), every row checked, corrected on screen or in the file, then added all together or not at all. Same rules as the admission form. One guardian per phone number: the same name is matched by itself, different names are asked about. An import can be undone while none of its records is in use. New table `import_runs`; new package `openspout/openspout`. `app/Services/Imports`, D40. |
| 2026-12-29 | Bulk 4 | Two class sheets: monthly fees (tuition, discount, late fee) at `/app/fees/classes` and student details (father, gender, date of birth, phone, address, religion, place of birth) at `/app/students/class-details`, with the permission of the single forms (`fee.update`, `students.edit`). Invoices already made keep their amounts. An old gap in a cell nobody changed does not stop a save. D40. |
| 2026-12-29 | Bulk 5 | Excel import for teachers, employees, books, stock items and expenses, with the rules and permission of each form; rows can also be typed or pasted on the page without a file. Undo works while none of the added records is in use or changed. Copy subjects from another class (`POST subjects/copy`; names already there are skipped) and a section's week to another section (`POST timetable/copy`; without teachers, overlaps and missing subjects are skipped and listed). Quiz marks take a column pasted from Excel. D40. |
| 2026-12-29 | fixes | Phone boxes took any 7 to 15 digits (34534563456) without grouping. Now a mobile typed without its 0 gets it, anything else must start with 0 or +, and the server checks the same (`App\Support\Phone`, the same rules as `lib/contact.ts`). Older mobiles saved without the 0 are shown as 0300-1234567, found by either spelling, and get the 0 when their form is next saved. ID cards need 13 digits or letters (passport), names take no digits, and number boxes take only numbers. Import and class sheets check these while typing. The classic phone boxes cut an 11-digit number to 10; they now hold it. |
