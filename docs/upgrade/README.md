# Aligarh upgrade plan: Laravel 13 + Vue 3 SPA

Status: **Phases 0–5 committed (Laravel 13, SPA API, Vue front-end foundation). Phase 6 in progress: 6.1 and 6.2 done.**
Branch: `upgrade/laravel-13-vue-spa` (never commit straight to `master`)
Tracker: [TRACKER.md](TRACKER.md) · Architecture: [ARCHITECTURE.md](ARCHITECTURE.md) · UI design: [UI_DESIGN.md](UI_DESIGN.md)

---

## 1. Goal

1. Move Aligarh from **Laravel 8 / PHP 7.3–8.0** to **Laravel 13 / PHP 8.4**, upgrading every library that
   has a supported version and replacing the ones that are abandoned.
2. Replace the Blade + jQuery + Vue 2 + Bootstrap 3 admin screens with a **single page app (SPA)** built
   with **Vue 3 + Vite + Tailwind CSS 4**, using the agreed dependency list (see ARCHITECTURE.md §3).
3. Review every page and feature one by one while moving it, so the new UI is cleaner and easier to use,
   not a copy of the old one.
4. Do it in small phases. Each phase ends with a review, then a commit.

Nothing in this plan changes the database schema unless a part says so, and every schema change gets its
own migration that runs on both landlord and tenant databases.

## 2. Current state (audit, 20 Dec 2026)

| Area | Today | Notes |
|---|---|---|
| Framework | `laravel/framework ^8.75` | End of life since Jan 2023, no security fixes. |
| PHP | `^7.3\|^8.0`, Docker image `php:8.0-apache` | PHP 8.0 is end of life. |
| Multi-tenancy | `stancl/tenancy ^3.6`, DB per tenant, domain identification | 61 tenant migrations, 5 landlord migrations. |
| Auth | Session login (`UserController`), Passport 10 for Guardian + TMS mobile APIs | Sanctum 2 installed but unused. |
| Permissions | Spatie permission 6, **permission name = route name**, `RouteNamePermissionsMiddleware`, tenant-level module switch (`PermissionDependencyService`) | Keep this model; the SPA must respect it. |
| Routes | `tenant_web.php` 253 routes in 37 module groups, `tenant_api.php` (Guardian + TMS) | Mostly `GET /x/edit/{id}` + `POST` forms, no REST. |
| Controllers | 38 admin controllers, ~8.3k lines; `FeesController` 1,029 lines, `StudentsController` 650 | Business logic lives inside controllers. |
| Views | 140 Blade files, ~42.7k lines; 59 use inline Vue 2, 73 use jQuery, 20 use DataTables | `students.blade.php` alone is 1,856 lines. |
| Printables | `admin/printable/*` + per-tenant override folder `printable/sags/*` via `PrintableViewHelper` | DomPDF. Keep as server-rendered PDF/print views. |
| Front-end build | `webpack.mix.js` exists but unused; assets served from `public/src` (Vue 2.5, lodash, moment, font-awesome) | |
| API docs | `l5-swagger 8` + `swagger-php 4`, 15 files with `@OA` docblock annotations | Newer swagger-php prefers PHP attributes. |
| Config writing | `larapack/config-writer` rewrites `config/feeses.php`, `config/certificates.php` at runtime | Abandoned package, and unsafe for multi-tenant (one file for all schools). |
| Localization | `resources/lang/en/*` (~1,600 lines) | Reuse in the SPA. |
| Tests | Only the two `ExampleTest` files | **Biggest risk**: no safety net. |
| Lock file | `composer.lock` is in `.gitignore` | Builds are not repeatable. |

Security and quality items found during the audit (fixed in the phases named):

- `GET /cmd` route with commented artisan calls inside the auth group → remove (Phase 1).
- Landlord webhook `POST /api/client/create|update` has no authentication ("need middleware" comment) → add signed secret check (Phase 3).
- Login validates `password` with `max:12`, which blocks strong passwords → fixed in Phase 4 (B11).
- `CheckForMaintenanceMode`, `fruitcake/laravel-cors`, `facade/ignition` are removed in newer Laravel → replaced in Phase 2.

## 3. Target stack

| Package | From | To |
|---|---|---|
| PHP | 7.3 / 8.0 | **8.4** (Laravel 13 needs 8.3+) |
| laravel/framework | 8.75 | **13.x** |
| stancl/tenancy | 3.6 | 3.10 |
| spatie/laravel-permission | 6.20 | 8.x |
| laravel/passport | 10 | 13 (only for Guardian + TMS mobile APIs) |
| laravel/sanctum | 2 | 4 (new: SPA cookie auth) |
| barryvdh/laravel-dompdf | `*` | 3.x (pinned) |
| yajra/laravel-datatables-oracle | `*` | 13.x while Blade pages exist, removed at cutover |
| darkaonline/l5-swagger / zircote/swagger-php | 8 / 4 | 12 / 5+ (annotations → PHP attributes) |
| fruitcake/laravel-cors | 2 | removed (built into Laravel) |
| larapack/config-writer | 1.0 | removed (settings move to tenant DB) |
| doctrine/annotations | 1.14 | removed |
| facade/ignition, nunomaduro/collision 5, phpunit 9 | | spatie/laravel-ignition, collision 8, PHPUnit 12 |
| Front end | Vue 2 (script tag), jQuery, Bootstrap 3, Mix | Vue 3.5, Vite 8, Tailwind 4, Pinia, Vue Router 5, Reka UI |

## 4. Strategy

**Backend: step through each Laravel version (8 → 9 → 10 → 11 → 12 → 13).** One version per part, each
with the official upgrade guide, `composer update`, the test suite green, and a smoke check of the key
screens. Jumping straight to 13 would mix six upgrade guides in one diff and make bugs hard to place.

**Front end: replace screens module by module ("strangler" approach).** The new SPA lives at `/app` on the
same tenant domain and uses the same login session. Old Blade screens keep working until their module is
rebuilt; the new sidebar links to the old screen for modules not yet moved. When all modules are moved,
`/` points to the SPA and the old views are deleted (printables stay).

**Backend for the SPA: a JSON API next to the old controllers**, not inside them. Business logic is pulled
out of the fat controllers into `app/Actions` / `app/Services` classes that both the old Blade controller
and the new API controller call, so behaviour stays the same during the move.

**Per part workflow** (every row in the tracker):
1. Read the old controller, views, JS and printables for the module; list every feature and edge case.
2. Write feature tests for the current behaviour (characterization tests) before changing it.
3. Build or change the code.
4. Run PHP tests, front-end tests, lint and build.
5. Update the tracker and write a short "how to check it" note.
6. Muhammad reviews → commit (and push once GitHub access is set up).

## 5. Phases

| Phase | Name | Outcome |
|---|---|---|
| 0 | Audit and plan | This folder. |
| 1 | Safety net | Repeatable dev setup (Docker PHP + MySQL), `composer.lock` committed, smoke and feature tests for login, tenancy, permissions and every index page, CI on GitHub Actions. |
| 2 | Laravel 9 and 10 | PHP 8.2, CORS/ignition/maintenance middleware replaced, Passport 11/12, Sanctum 3, Flysystem 3, Symfony Mailer. |
| 3 | Laravel 11, 12, 13 | PHP 8.4, slim `bootstrap/app.php` skeleton, Spatie permission 8, Passport 13, Sanctum 4, dompdf 3, swagger attributes, config-writer replaced, Vite replaces Mix. |
| 4 | API layer for the SPA | Sanctum SPA auth, `/spa-api/v1` routes, API Resources, Form Requests, permission mapping, error and pagination format, shared Actions. |
| 5 | Front-end foundation | Vite + Vue 3 app shell, design system (tokens, components), router guards, stores, HTTP client, data table, forms, i18n, tests. |
| 6 | Module by module redesign | 13 parts (see tracker), each with review and commit. |
| 7 | Cutover and clean-up | SPA becomes the default, old views and `public/src` assets deleted, docs, performance and accessibility pass, deploy guide. |

## 6. Risks and how we handle them

| Risk | Impact | Handling |
|---|---|---|
| No tests today | Upgrade breaks a screen silently | Phase 1 adds characterization tests before any upgrade. |
| Live server PHP version | Laravel 13 will not boot on PHP < 8.3 | VPS runs Docker; image moves to `php:8.4-apache` in Phase 3. |
| Guardian / TMS mobile APIs | Passport 13 changes token and client tables | Not in use today, so the API can be upgraded and improved; covered by feature tests and Swagger docs. |
| Spatie permission 6 → 8 | Cache and model changes could hide menu items or block users | Tests for every role; follow the package UPGRADING guide; clear permission cache in deploy steps. |
| Tenant data | Migrations must run for every school | Every schema change ships as a tenant migration and is tested with two tenants. |
| Runtime config writes (`config/feeses.php`, `config/certificates.php`) | All schools share one file; breaks with `config:cache` | Move to a `settings` table per tenant with a one-time import from the current files. |
| Per-tenant printables (`sags`) | Custom report layouts could change | Printables stay as Blade/DomPDF; only their data loading is touched. |
| Big-bang UI change confuses staff | Support load | Strangler rollout: one module at a time, old screen available until sign-off. |

## 7. Decisions

All questions and answers are in the tracker's "Decisions" section. In short: PHP 8.4 on the Docker VPS,
Guardian/TMS APIs are upgraded with the rest (no live clients today), old screens stay until every module
is moved and compared, TypeScript in the front end, English only for now, navy (from the logo) + gold theme.
