# Deploying the upgraded backend (after Phase 3)

Laravel 13 on PHP 8.4. Old screens are unchanged; this deploy changes the framework, libraries
and a few database tables. Do it first on a staging copy with a copy of the live databases.

## Before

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

## Phase 6 and 7 (new screens for everything, mobile APIs, indexes)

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

## Check after deploy

- Log in on one school; open Dashboard, Students, Fees, Exams, System settings.
- Open `/app` and walk through the new screens; the menu shows the same items as before.
- As a user with Log in as, sign in as a teacher from Users and use "Back to my account".
- Print one fee challan and one result sheet.
- `php artisan about` shows Laravel 13.x and PHP 8.4.x.

## Roll back

`php artisan down`, restore the previous release and the `php:8.2`/`8.0` image, restore the database
backups taken above, `php artisan optimize:clear`, `php artisan up`.
