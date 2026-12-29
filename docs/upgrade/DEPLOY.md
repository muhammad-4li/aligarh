# Deploying the upgrade branch (`upgrade/laravel-13-vue-spa`)

Laravel 13 on PHP 8.4, the new Vue interface at `/app`, and the classic screens still in place.
Part 1 is the whole deploy, in order, for the Docker server. Part 2 explains each step.
Try it first on a staging copy with a copy of the live databases if you can.

Every `php` and `npm` command runs inside the `web` container, so each one starts with
`docker compose exec web`. Run them from the project folder on the server.

# Part 1: step by step

### 1. Before you start

```bash
cd /path/to/aligarh
git rev-parse HEAD > ~/aligarh-before-upgrade.txt      # the release to roll back to
docker compose exec web php artisan down                # maintenance mode
```

Back up the landlord database and **every** school database (for example with `mysqldump`,
one file per database), and keep a copy of `.env`.

### 2. Get the code and rebuild the container

```bash
git fetch origin
git checkout upgrade/laravel-13-vue-spa
git pull origin upgrade/laravel-13-vue-spa
docker compose up -d --build web                        # new image: PHP 8.4 + Node
```

### 3. Edit `.env`

Add or change these lines (keep everything else):

```env
MAIL_MAILER=smtp                                        # replaces MAIL_DRIVER (the old name still works)
LANDLORD_WEBHOOK_SECRET=<a long random value>           # e.g. from: openssl rand -hex 32
APP_ENV=production
APP_DEBUG=false                                         # never true on the live server: errors would show code and settings
SESSION_SECURE_COOKIE=true                              # when the site runs on HTTPS (it should)
FILES_DISK=files                                        # or s3, see "File storage" in Part 2
```

Then add the same secret in Invoice Ninja → Settings → Webhooks as the header
`X-Aligarh-Webhook-Secret`, or new schools will not be created (see Part 2).

### 4. Install packages and build the new interface

```bash
docker compose exec web composer install --no-dev --optimize-autoloader
docker compose exec web npm ci
docker compose exec web npm run build                   # writes public/build
```

If `node_modules` or `public/build` end up owned by root, run the two npm lines as your user:
`docker compose exec -u "$(id -u):$(id -g)" -e npm_config_cache=/tmp/.npm web npm ci` (same for `npm run build`).

### 5. Passport keys (guardian and TMS apps)

Only if `storage/oauth-private.key` or `storage/oauth-public.key` is missing:

```bash
docker compose exec web php artisan passport:keys
```

### 6. Update the databases, in this order

```bash
docker compose exec web php artisan migrate --force                                    # landlord
docker compose exec web php artisan tenants:migrate --force                            # every school: new tables and indexes
docker compose exec web php artisan tenants:passport-clients                           # every school: login client for the apps
docker compose exec web php artisan tenants:seed --class=PermissionsUpdateSeeder --force   # every school: new and retired permissions
docker compose exec web php artisan tenants:run permission:cache-reset                 # every school: clear cached permissions
docker compose exec web php artisan files:import-legacy                                # every school: photos and logos into the file store
```

`files:import-legacy` copies the photos and logos saved before the file store into it (see "File storage"
in Part 2). Old photos keep showing even before it runs. It leaves the old files where they are; once you
have checked a few photos, `files:import-legacy --delete-old` removes them. It is safe to run again.

If `tenants:migrate` stops on a school that already has old Passport tables (`oauth_clients` with a
number `id`), drop that school's five `oauth_*` tables and run it again; no app uses them today.

### 7. Clear caches and go live

```bash
docker compose exec web php artisan optimize:clear
docker compose exec web php artisan optimize
docker compose exec web php artisan queue:restart       # if you run a queue worker
docker compose exec web php artisan up
```

### 8. Check

- Open `https://<school domain>/`: it now opens the new interface (`/app`) and its sign-in page.
  Go through the new screens; the menu has the same items. The classic screens still open by their own
  addresses, for example `/dashboard` or `/students`, if you want to compare.
- Print one fee voucher and one result card.
- Under Roles, give **Log in as another user** to the roles that should have it (only Developer has it at
  first). If the school limits its modules, tick it first under System settings, Modules.
- `docker compose exec web php artisan about` shows Laravel 13.x and PHP 8.4.x.

### Optional, any time later

```bash
docker compose exec web php artisan fees:check-invoice-totals          # report old wrong invoice totals
docker compose exec web php artisan fees:check-invoice-totals --fix    # correct the unpaid ones
```

### If something goes wrong: roll back

```bash
docker compose exec web php artisan down
git checkout "$(cat ~/aligarh-before-upgrade.txt)"
docker compose up -d --build web                        # the old image again
```

Restore the database backups from step 1 and the old `.env`, then
`docker compose exec web php artisan optimize:clear` and `docker compose exec web php artisan up`.

# Part 2: details

## File storage

Every uploaded file (student, teacher and employee photos, the school logo) is listed in one table,
`files`, in the landlord database, with the school it belongs to (`tenant_id`), its type, size and a
SHA-256 checksum. The file itself is kept on the files disk under `tenants/<school id>/<kind>/<id>.<ext>`,
so one school's files sit together. A school only ever reaches its own rows; files are sent through the
app after the permission check, never from a public address. The code is `App\Services\Files`.

By default the files disk is this server, `storage/app/files` (keep it in your backups). To use S3, or an
S3-compatible store such as DigitalOcean Spaces, Cloudflare R2 or MinIO, set in `.env`:

```env
FILES_DISK=s3
AWS_ACCESS_KEY_ID=...
AWS_SECRET_ACCESS_KEY=...
AWS_DEFAULT_REGION=ap-south-1           # your bucket's region
AWS_BUCKET=aligarh-files                # a private bucket (no public access)
# Only for S3-compatible stores:
# AWS_ENDPOINT=https://<region>.digitaloceanspaces.com
# AWS_USE_PATH_STYLE_ENDPOINT=true      # MinIO
```

Then run `php artisan optimize:clear`. New uploads go to S3 at once. `files:import-legacy` moves the older,
pre-store photos into whichever disk is set. Files already in the store on this server stay readable
(each row remembers its disk); to move them to S3 as well, copy `storage/app/files/tenants` into the
bucket's root as it is, then run `UPDATE files SET disk = 's3' WHERE disk = 'files';` on the landlord database.

Upload limits are in `config/files.php` (photos 8 MB, logo 2 MB, 40 megapixels at most; change with
`FILES_PHOTO_MAX_KB`, `FILES_LOGO_MAX_KB`, `FILES_MAX_PIXELS`). Pictures are checked by their content,
shrunk (photos to 800 x 800 JPEG, the logo to 600 x 600 PNG) and saved again, so nothing hidden in a file
is kept. PHP's own limits are in `docker/php.ini` (10 MB a file); rebuild the image after changing it.

## Backups and maintenance mode

1. **Back up** the landlord database and every school database.
2. Note the current release (git commit) so you can roll back.
3. Pick a quiet time; put the app in maintenance mode: `php artisan down`.

## Server and code

1. Rebuild the container with the new image (`docker/Dockerfile` now uses `php:8.4-apache`):
   `docker compose build web && docker compose up -d web`.
2. Check out the release and install PHP packages without dev tools:
   `composer install --no-dev --optimize-autoloader`.
3. `.env` changes:
   - `MAIL_MAILER=smtp` (replaces `MAIL_DRIVER`; the old name still works).
   - `LANDLORD_WEBHOOK_SECRET=<long random value>` (see "Invoice Ninja" below).
   - Optional: `APP_TIMEZONE` (the old `TimeZone` still works).
4. Passport keys (mobile apps): if `storage/oauth-private.key` and `storage/oauth-public.key`
   are missing, run `php artisan passport:keys`.

## Database

Run in this order:

```bash
php artisan migrate --force                    # landlord: moves old "systemInfo" school settings to "system_info"
php artisan tenants:migrate --force            # every school: Passport tables, tenant_settings (fee scenario)
php artisan tenants:passport-clients           # every school: login client for the Guardian/TMS apps
php artisan tenants:run permission:cache-reset # every school: clear cached roles/permissions
php artisan optimize:clear && php artisan optimize
php artisan up
```

Notes:
- `tenant_settings` is filled from the server's current `config/feeses.php`, so every school keeps the
  fee scenario it has today. From now on each school's fee scenario is saved separately.
- If a school database already has old Passport tables (`oauth_clients` with an integer `id`),
  drop the five `oauth_*` tables in that school before `tenants:migrate` (no app uses them today).

## New screens' API (Phase 4)

- No migrations and no `.env` changes. The new API answers on each school's domain under
  `/spa-api/v1`; `/app` shows a blank page until the Vue app is built in Phase 5.
- API docs: `/spa-api/documentation` reads the committed `storage/api-docs/spa-api-docs.json`.
  After changing the API, run `php artisan l5-swagger:generate spa` and commit the file.
- Mobile API docs (6.14): `/api/documentation` (developers only) reads `storage/api-docs/api-docs.json`.
  After changing the guardian or TMS API, run `php artisan l5-swagger:generate default` and commit the file.
  The public file `public/api-docs/api-docs.json` was removed.
- Passwords longer than 12 characters now work on the old login, the mobile logins and the users screen.

## New screens' front end (Phase 5)

The Vue app is built into `public/build` (not committed). The app's Docker image has Node.js 24
and npm 11, so npm runs inside the `web` container. After pulling this change, rebuild the image once:

```bash
docker compose up -d --build
```

Then, on every deploy after `git pull`:

```bash
docker compose exec web npm ci          # install exactly the locked packages
docker compose exec web npm run build   # type-check and build public/build
```

Other commands:

```bash
docker compose exec web npm install     # after changing package.json
docker compose exec web npm test        # screen tests
docker compose exec web npm run dev     # live reload on port 5173 (stop with Ctrl+C)
```

- Commands run as root inside the container. If `node_modules` or `public/build` then belong to root
  on the server, run them as your user instead: `docker compose exec -u "$(id -u):$(id -g)" -e npm_config_cache=/tmp/.npm web npm ci`.
- For live reload on the VPS, set `VITE_HMR_HOST` in `.env` to the name you open in the browser,
  and open port 5173. Delete `public/hot` if the site still looks for the dev server after you stop it.
- `node_modules` made inside Docker is for Linux. On a Mac, use either Docker or your own npm, not both.

Then open `https://<school domain>/app`. Until a module is rebuilt, its menu item opens the classic screen.
The classic screens keep using the committed `public/css/tailwind.css`; Laravel Mix is gone.

## Invoice Ninja webhook

The webhook that creates and updates schools (`POST /api/client/create|update` on the central domain)
now needs a shared secret. In Invoice Ninja → Settings → Webhooks, add a header
`X-Aligarh-Webhook-Secret` with the same value as `LANDLORD_WEBHOOK_SECRET`.
Without it the webhook answers 401 and no school is created.

## Old invoice totals (optional, any time after deploy)

```bash
php artisan fees:check-invoice-totals          # report only
php artisan fees:check-invoice-totals --fix    # correct unpaid invoices
```

## New screens for everything, mobile APIs, indexes (Phases 6 and 7)

```bash
php artisan tenants:migrate --force              # adds indexes on the busiest tables (skips ones a school already has)
php artisan tenants:seed --class=PermissionsUpdateSeeder --force   # every school: add new permissions, drop retired ones
php artisan l5-swagger:generate spa && php artisan l5-swagger:generate default   # only if you changed an API
php artisan optimize:clear
```

- The permission update adds **Log in as another user** (`users.login.as`) and removes the classic
  SMS screen's permissions. Only the Developer role gets the new permission by itself: give it to other
  roles under Roles. If a school limits its modules, tick it first under System settings, Modules.
- Adding the indexes takes a few seconds per school on large attendance tables; run it in a quiet hour.
- The guardian and TMS apps keep working with their old builds. A parent now sees only their own children.
- Mobile API docs: `/api/documentation` (developers only); the old public file `public/api-docs/api-docs.json` is gone.

## Performance reports (from 29 Dec 2026)

```bash
php artisan tenants:migrate --force              # quizzes get a subject; new tables student_reviews, staff_appraisals
php artisan tenants:seed --class=PermissionsUpdateSeeder --force   # adds the four permissions below
php artisan tenants:run permission:cache-reset
npm ci && npm run build
```

- Migrate before people use the new build: adding a quiz writes the new `subject_id` column.
- **Rate Students Monthly** (`student-reviews.make`) goes to the Developer role only. Give it to teachers under
  Roles. If a school limits its modules, tick it first under System settings, Modules.
- **View Student Performance Reports** (`student-performance.index`) opens Reports, Performance and the button on a
  student's profile. It shows every class, so give it to heads and coordinators first. Same steps as above.
- **Appraise Teachers and Staff** (`staff-appraisals.make`) and **View Staff Performance Reports**
  (`staff-performance.index`) are for the principal and the heads: they show everyone's appraisals. Nobody can add,
  change or remove their own.
- Weights and limits: System settings, Performance. The defaults are in `config/performance.php`; nothing has to be set.

## Bulk entry and imports (from 29 Dec 2026)

```bash
composer install --no-dev --optimize-autoloader  # new package openspout/openspout (reads and writes Excel files)
php artisan tenants:migrate --force              # new table import_runs
npm ci && npm run build
```

- No new permissions: each sheet and import needs the permission of its one-by-one form (for example `students.add`
  to import students, and `guardian.add` when the file has new guardians).
- An import takes up to 1,000 rows and 5 MB. PHP's `upload_max_filesize` and `post_max_size` must allow that.
