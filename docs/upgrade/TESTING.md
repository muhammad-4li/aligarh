# Running the tests

The suite needs PHP 8.3+ (production runs 8.4), Composer, MySQL 8 (or MariaDB 10.6+) and Node 22.

```bash
composer install
npm ci --prefix tests/js          # jsdom, used to render printable pages
cp .env.example .env && php artisan key:generate
php artisan passport:keys        # mobile API tests create tokens
composer test
```

Database settings come from `.env` (`DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`). The tests
create and drop **their own** databases, `aligarh_test_landlord` and `aligarh_test_demo`; they never
touch `aligarh_landlord` or a school's database. With Docker: `docker compose --profile services up -d`
starts MySQL on port 3306 (root / `password`).

## How the tests work

- `tests/TenantTestCase.php` builds the landlord DB and one school ("demo", domain
  `demo.aligarh.test`) once per run: migrations, the normal seeders, then `DemoSchoolSeeder`
  (2 classes, 4 students, 2 guardians, a teacher, an employee, invoices, attendance, an exam, ...).
- Each test runs inside a transaction on both databases and is rolled back, and the clock is
  fixed at **20 Oct 2025 09:00** (inside the demo academic session).
- Requests go to `http://demo.aligarh.test/...`, so the real tenancy and permission middleware run.

## Test groups

| Folder | What it protects |
|---|---|
| `tests/Feature/Smoke` | Login, school active/inactive, every legacy page opens for Developer and is refused without permission, profile/edit/print pages with data. |
| `tests/Feature/Characterization` | Today's fee and exam-result behaviour, including the text of printed invoices, fee vouchers and result sheets, and the per-school fee scenario. |
| `tests/Feature/Api` | Guardian app login and token use; the landlord webhook (secret, settings). |
| `tests/Feature/Commands` | `fees:check-invoice-totals`. |

## Snapshots

Printed pages are compared as visible text with files in `tests/__snapshots__`. Pages whose numbers
are worked out by Vue in the browser are first rendered in jsdom (`tests/js/render-page.mjs`), in the
school's time zone.

- A new snapshot is written on the first run and the test is marked incomplete: read the file, check it
  is right, run again.
- After an intended change: `UPDATE_SNAPSHOTS=1 composer test`, then review the diff in git.
