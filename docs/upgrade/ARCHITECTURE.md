# Target architecture

This is the structure every phase builds toward. When a part needs to differ, update this file in the same
commit and note the reason in the tracker's Decisions section.

## 1. Request flow

```
Browser (tenant domain, e.g. school.hashmanagement.com)
  │
  ├── GET /app/{any?}            → SpaController@show → resources/views/spa.blade.php (Vite entry)
  ├── /spa-api/v1/*              → JSON API (same session cookie + CSRF as the legacy screens, see D9)
  ├── /printables/*, existing PDF routes → Blade + DomPDF (unchanged rendering)
  ├── legacy Blade routes        → kept until their module is moved (Phase 6), deleted in Phase 7
  └── /api/guardian/*, /api/tms/* → Passport bearer tokens for mobile apps (contract unchanged)
```

All tenant routes run inside the tenancy middleware (`InitializeTenancyByDomain`,
`PreventAccessFromCentralDomains`, `tenant.active`).

## 2. Backend

### 2.1 Folder layout (additions)

```
app/
  Actions/<Module>/              Single-purpose write operations (CreateStudent, CollectFee, PromoteStudents)
  Services/<Module>/             Read/query logic shared by API, Blade and reports (FeeCalculator, ResultCalculator)
  Http/
    Controllers/Spa/V1/          Thin JSON controllers, one per resource
    Requests/<Module>/           Form Requests: validation + authorization
    Resources/<Module>/          API Resources: the only shape the SPA sees
    Middleware/
      RouteNamePermissionsMiddleware.php   kept for Blade routes
      EnsurePermission.php                 used by SPA routes: ->middleware('permission.route:students.index')
  Support/                       Money (big decimal helpers), Dates (d/m/Y ↔ ISO), Settings (tenant settings)
routes/
  tenant_web.php                 legacy Blade routes (shrinks each Phase 6 part)
  tenant_spa.php                 /spa-api/v1 routes, grouped by module
  tenant_api.php                 mobile APIs (unchanged contract)
```

### 2.2 Permissions

Permission names in the database stay exactly as they are (`students.index`, `fee.collect`, ...), so roles
already set up by schools keep working. SPA API routes get their own route names (`spa.students.index`)
and declare the legacy permission they need:

```php
Route::get('students', [StudentController::class, 'index'])
    ->name('spa.students.index')
    ->middleware('permission.route:students.index');
```

`EnsurePermission` runs the same two checks as today: tenant module enabled (`PermissionDependencyService`)
and the user's role has the permission (both live in `App\Support\Permissions`). `GET /spa-api/v1/me`
returns the user, the school, the active academic session, the sessions the user may switch to, and the
permission names the user can really use (role permissions with the school's switched-off modules already
removed; Developers keep everything). The SPA uses them to hide menu items and buttons. The server always
re-checks; hiding in the UI is only for comfort.

### 2.3 API conventions

- REST resources: `GET /students`, `POST /students`, `GET /students/{id}`, `PUT /students/{id}`,
  `DELETE /students/{id}`, plus named actions where REST does not fit: `POST /students/{id}/leave`.
- List endpoints use `App\Support\ListQuery`:
  `?search=ali&sort=-date_of_admission&filter[class_id]=3&filter[gender]=Male,Female&page=2&per_page=25`.
  Only whitelisted columns can be searched, sorted or filtered; `-` means descending; `per_page` is capped
  at 100. The response is Laravel's paginated resource collection:
  `{ data: [...], links: {...}, meta: { current_page, per_page, total, last_page, ... } }`.
- Errors are always JSON on `/spa-api/*`: 401 not signed in, 403 no permission, 404, 419 expired CSRF token
  (the SPA fetches a fresh cookie and retries once), 422 validation, 429 too many tries.
- Validation errors: Laravel's standard `422 { message, errors: { field: [..] } }`, mapped to form fields
  by the SPA.
- Money is sent as **strings** (e.g. `"1500.00"`) and handled with `big.js` in the SPA, never floats.
- Dates are ISO `YYYY-MM-DD` on the wire. The legacy `d/m/Y` academic session format is converted in one
  place (`App\Support\Dates`) until the column is migrated.
- Files (PDF, Excel, ID cards) are downloaded with `responseType: 'blob'` and `js-file-download`.
- Every endpoint has a feature test for: allowed role → 200, missing permission → 403, module disabled for
  tenant → 403, validation → 422.

### 2.4 Settings that are written at runtime

`config/feeses.php` and `config/certificates.php` are rewritten by the app today, shared by all schools.
They move to a `tenant_settings` table (key, JSON value) read through `App\Support\TenantSettings`, with a
migration that imports the current file values into every tenant (done in Phase 3 for `feeses`).

### 2.5 Sign-in and API docs

- The SPA is served from the school's own domain, so it signs in with the normal Laravel session:
  `POST /spa-api/v1/auth/login` (user name or email, staff accounts only), then every call sends the session
  cookie and the `X-XSRF-TOKEN` header (axios does this by itself). No tokens are kept in the browser.
- Login is limited to 5 tries a minute per account and address, and 30 a minute per address.
- The OpenAPI document for `/spa-api/v1` is written as swagger-php **spec attributes** next to the code:
  operations on the controllers in `app/Http/Controllers/Spa/V1`, shared schemas and error responses in
  `app/OpenApi/Spa`. `php artisan l5-swagger:generate spa` writes `storage/api-docs/spa-api-docs.json`,
  shown at `/spa-api/documentation`. A test fails when a `spa.*` route has no documented operation.

## 3. Front end

### 3.1 Dependencies (as agreed)

```json
"dependencies": {
  "@fontsource/inter": "^5.1.1",
  "@lucide/vue": "^1.31.0",
  "@unhead/vue": "^3.3.1",
  "@vueuse/core": "^14.4.0",
  "axios": "^1.7.9",
  "big.js": "^7.0.1",
  "chart.js": "^4.4.7",
  "class-variance-authority": "^0.7.1",
  "clsx": "^2.1.1",
  "dayjs": "^1.11.13",
  "html-to-image": "^1.11.11",
  "js-file-download": "^0.4.12",
  "jsbarcode": "^3.11.6",
  "lodash-es": "^4.17.21",
  "pinia": "^4.0.2",
  "qrcode.vue": "^3.4.1",
  "reka-ui": "^2.10.1",
  "tailwind-merge": "^3.6.0",
  "tw-animate-css": "^1.4.0",
  "vee-validate": "^4.15.0",
  "vue": "^3.5.13",
  "vue-chartjs": "^5.3.2",
  "vue-router": "^5.2.0",
  "vue-sonner": "^2.0.9",
  "zod": "^4.6.7"
},
"devDependencies": {
  "@tailwindcss/vite": "^4.3.3",
  "@vitejs/plugin-vue": "^6.0.8",
  "@vue/test-utils": "^2.4.11",
  "jsdom": "^30.0.1",
  "laravel-vite-plugin": "^3.1.3",
  "tailwindcss": "^4.0.0",
  "vite": "^8.2.1",
  "vitest": "^4.1.10"
}
```

All versions were checked on npm on 20 Dec 2026. Approved additions (dev only, for TypeScript):
`typescript` (pinned to 6.0, see D11), `vue-tsc`, `@types/big.js`, `@types/lodash-es`, `@types/node`. Any other
extra package is added only after approval and listed in the tracker. Installing needs **npm 11** (Node 24);
`package.json` has an `overrides` entry that moves `glob` and `minimatch` (used only by `@vue/test-utils`) past
known advisories.

What each one is for:

| Package | Use |
|---|---|
| reka-ui + class-variance-authority + clsx + tailwind-merge | Accessible headless components (dialog, select, popover, tabs, combobox) styled with variants; `cn()` helper merges classes. |
| tailwindcss 4 + @tailwindcss/vite + tw-animate-css | Styling with design tokens in CSS `@theme`, enter/leave animations. |
| @lucide/vue | All icons. |
| @fontsource/inter | Self-hosted font, no Google Fonts call. |
| pinia | Stores: auth/me, academic session, UI (sidebar, theme). |
| vue-router | Routes per module, permission guards, lazy-loaded pages. |
| axios | One HTTP client with CSRF cookie, 401/403/419/422 handling. |
| vee-validate + zod | Form state + schemas; server 422 errors mapped onto fields. |
| @vueuse/core | Debounce, media queries, local storage, dark mode, keyboard shortcuts. |
| @unhead/vue | Page titles (`Students · Aligarh`). |
| vue-sonner | Toasts. |
| chart.js + vue-chartjs | Dashboard and report charts. |
| dayjs | Dates (with `customParseFormat` for `d/m/Y`). |
| big.js | Fee and money maths without float errors. |
| jsbarcode, qrcode.vue, html-to-image | ID cards, fee challans, export of a card or chart as an image. |
| js-file-download | Saving PDF/Excel blobs. |
| lodash-es | Small utilities, tree-shaken. |
| vitest + @vue/test-utils + jsdom | Unit and component tests. |

### 3.2 Folder layout

```
resources/js/
  main.ts                    createApp, pinia, router, head, global styles
  App.vue                    <RouterView/> + <Toaster/>
  styles/app.css             @import "tailwindcss"; @theme tokens; base layer
  lib/
    http.ts                  axios instance, interceptors, error normalisation
    cn.ts                    clsx + tailwind-merge
    money.ts                 big.js helpers: add, sum, format("Rs 1,500")
    dates.ts                 dayjs setup, parse/format helpers
    download.ts              blob download helper
    permissions.ts           can(), canAny()
  i18n/                      t('labels.student_name') backed by JSON exported from resources/lang
  types/                     shared API types (Paginated<T>, User, AcademicSession, ...)
  stores/                    auth.ts, session.ts, ui.ts
  router/
    index.ts                 createRouter, merges module routes
    guards.ts                auth check, permission check, page title
  layouts/
    AppLayout.vue            sidebar + topbar + content
    AuthLayout.vue           login / reset password
    PrintLayout.vue          for on-screen printable previews
  components/
    ui/                      Button, Input, Textarea, Select, Combobox, Checkbox, Switch, Dialog, Sheet,
                             DropdownMenu, Tabs, Tooltip, Badge, Card, Avatar, Skeleton, Pagination, ...
    app/                     AppSidebar, AppTopbar, PageHeader, DataTable, FilterBar, EmptyState,
                             StatCard, ConfirmDialog, FormField, MoneyInput, DatePicker, SessionSwitcher
  composables/               useTable, useResourceForm, useConfirm, usePermission, useDownload
  modules/
    students/
      routes.ts              { path: 'students', component: () => import('./pages/StudentList.vue'), meta: { permission: 'students.index', title: ... } }
      api.ts                 list(), get(), create(), update(), leave()
      schemas.ts             zod schemas shared by create/edit forms
      pages/                 StudentList.vue, StudentForm.vue, StudentProfile.vue
      components/            StudentCard.vue, GuardianPicker.vue
      __tests__/
    fees/ exams/ attendance/ ...  (same shape)
```

Rules:

- Pages are lazy-loaded per module so each school downloads only what it opens.
- A page talks to the server only through its module's `api.ts`.
- Components in `components/ui` know nothing about Aligarh; components in `components/app` know the app
  but not a module; module components stay inside their module.
- No global CSS beyond tokens and base styles; everything else is utility classes and component variants.
- Every list page uses `DataTable` (server-side paging, sort, search, column visibility, empty and loading
  states) so all lists behave the same.

### 3.3 Build

`vite.config.ts` uses `laravel-vite-plugin` with input `resources/js/main.ts`, `@vitejs/plugin-vue` and
`@tailwindcss/vite`. Output goes to `public/build` (git-ignored), served with `@vite` in `spa.blade.php`.
`npm run dev`, `npm run build` (runs `vue-tsc --noEmit` first), `npm run test` scripts. API response types live in `resources/js/types/` and each module's `api.ts`.

## 4. Testing

| Layer | Tool | What |
|---|---|---|
| PHP feature | PHPUnit 12 (Laravel 13 default) | Each API endpoint, each legacy index page until removed, tenancy, permissions. |
| PHP unit | PHPUnit | Actions and Services (fee totals, grade calculation, promotions). |
| Front-end unit | Vitest | `lib/*`, stores, composables, zod schemas. Tests sit next to the code in `__tests__/*.test.ts`. |
| Component | Vitest + @vue/test-utils + jsdom | DataTable, forms, permission-hidden buttons. |
| CI | GitHub Actions | `php` job: PHP 8.4 + MySQL 8.4, `composer test`. `frontend` job: Node 24, `npm ci`, `npm audit`, `npm run typecheck`, `npm test`, `vite build`. |
