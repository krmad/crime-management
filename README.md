# Crime Management Operations

A role-based internal workspace for recording crime cases, linking suspects and victims, managing evidence custody, and producing operational reports.

## Overview

Crime Management Operations is a Laravel web application for authorized personnel. It provides a role-scoped case workflow from report creation through investigation, judgment, closure, evidence handling, and reporting.

### Key features

- **Dashboard** with role-scoped case statistics and recent activity.
- **Case management** with hierarchical classification, assignment, investigation notes, judgment recording, and closure.
- **People management** for suspects and victims, including case links, relationship status, and notes.
- **Evidence management** with private file upload/download, reference numbers, item details, and a custody log for transfers, releases, and disposal.
- **Reports** with date, status, and classification filters, summary counts, outcomes, investigator workload, and filtered CSV export.
- **Gunshot alert operations** with a live sensor map, alert acknowledgement/dispatch/resolution workflow, false-alarm handling, audit trails, history, and optional case linking or case creation.
- **Gunshot sensor administration** with sensor registration, API-key rotation/revocation, heartbeat status, and test alert generation.
- **User and officer administration** with account activation/deactivation, role assignment (including Judge accounts), and officer profile archival.
- **Account management** through Laravel Breeze: login, password reset, email verification, password confirmation, and profile updates.
- **Consistent branding and dark mode** using a shared inline shield-and-checkmark logo, a configurable application name, and a saved light/dark preference.

There is no public registration route; users are created by an administrator.

## Technology stack

| Layer | Technology |
| --- | --- |
| Backend | Laravel 13, PHP 8.3+ (tested with PHP 8.4) |
| Authentication | Laravel Breeze |
| Frontend | Blade, Tailwind CSS 4, Alpine.js 3, Vite 8 |
| Testing | Pest 5, PHPUnit |
| Formatting | Laravel Pint |
| Default database | SQLite |
| Development tooling | Laravel Boost, Laravel Pail |

The application is configured for SQLite by default, but Laravel's MySQL, MariaDB, PostgreSQL, and SQL Server connections remain available in `config/database.php`.

## Requirements

- PHP 8.3 or newer with the SQLite PDO extension
- Composer 2
- Node.js 20.19+ or 22.12+ (required by Vite 8), with npm
- Git

The checked-in test suite uses an in-memory SQLite database configured in `phpunit.xml`, so tests do not require a separate database server.

## macOS installation

Install the runtime dependencies with Homebrew:

```bash
brew install php@8.4 composer node
```

Clone the repository and install the application:

```bash
git clone <repository-url> crime-management
cd crime-management
composer setup
php artisan db:seed
composer run dev
```

`composer setup` installs PHP and npm dependencies, copies `.env.example` to `.env` when needed, generates the application key, runs migrations, and builds frontend assets. `php artisan db:seed` creates the crime categories and a local developer user.

Existing installations created before the Judge role work should run `php artisan migrate` once. Migration `2026_11_26_044904_add_deleted_at_to_officer_profiles_table.php` adds `deleted_at` to `officer_profiles` so officer profiles can be archived when an officer becomes a Judge; no reseeding is required.

If you prefer to run each service manually:

```bash
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
composer install
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

In another terminal, run Vite for frontend development:

```bash
npm run dev
```

The default local URL is `http://localhost:8000`.

## Environment setup

Key settings in `.env`:

- `APP_NAME` and `APP_BRAND_NAME`: set to `Crime Management Operations` in `.env.example`; the visible branding uses `APP_BRAND_NAME` with a full-name fallback.
- `APP_URL`: defaults to `http://localhost:8000`.
- `DB_CONNECTION`: defaults to `sqlite`; the SQLite file defaults to `database/database.sqlite`.
- `DB_JOURNAL_MODE`: defaults to `WAL`, which keeps sensor ingestion responsive while the SQLite database is being read.
- `SESSION_DRIVER`, `CACHE_STORE`, and `QUEUE_CONNECTION`: default to `database`, so migrations are required before login.
- `FILESYSTEM_DISK`: defaults to `local`; evidence files are stored privately and downloaded through authorized routes.
- `MAIL_MAILER`: defaults to `log` for local development.
- `GUNSHOT_*`: tune deduplication, confidence, rate limiting, ingestion age limits, history pagination, and live-stream polling/lifetime limits for gunshot alerts.

To use MySQL instead of SQLite, create the database and update the `DB_*` values in `.env` before running migrations:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=crime_management
DB_USERNAME=your_user
DB_PASSWORD=your_password
```

Then run:

```bash
php artisan migrate --seed
```

## Crime prevention scheduler

The `prevention:check-thresholds` command is registered in `routes/console.php` and runs hourly. Threshold alerts are only evaluated while a scheduler process is running:

```bash
php artisan schedule:work
```

In production, configure the standard Laravel scheduler cron entry or a long-running process manager so this command executes continuously.

## Gunshot sensor ingestion API

Sensors authenticate with an API key in the `X-Sensor-Key` header. Keys are issued as `prefix.secret`; only the lookup prefix and a SHA-256 hash are stored. Missing or invalid keys receive `401`, while disabled or revoked sensors receive `403`.

Create a sensor from the console and copy the returned plaintext key immediately, because it is not retrievable later:

```bash
php artisan tinker --execute '$sensor = App\Models\GunshotSensor::query()->create(["name" => "Market Square", "area_key" => "downtown district", "latitude" => 9.03, "longitude" => 38.74]); echo $sensor->plainApiKey;'
```

Send a detection to `POST /api/v1/gunshots`:

```bash
curl -X POST http://localhost:8000/api/v1/gunshots \
  -H "Content-Type: application/json" \
  -H "X-Sensor-Key: <prefix>.<secret>" \
  -d '{
    "detected_at": "2026-12-05T08:15:00Z",
    "latitude": 9.0301,
    "longitude": 38.7401,
    "confidence": 0.92,
    "audio_url": "https://example.com/audio/detection.wav"
  }'
```

| Field | Rules |
| --- | --- |
| `detected_at` | Required ISO-8601 timestamp; cannot be in the future or older than `GUNSHOT_MAX_INGEST_AGE_SECONDS` (default 300). |
| `latitude` | Required number between -90 and 90. |
| `longitude` | Required number between -180 and 180. |
| `confidence` | Required number between 0 and 1; values below `GUNSHOT_MINIMUM_CONFIDENCE` (default 0.5) are flagged as low confidence. |
| `audio_url` | Optional HTTPS URL. |

Detections from any sensor that fall within `GUNSHOT_DEDUP_RADIUS_METERS` (default 500) and `GUNSHOT_DEDUP_WINDOW_SECONDS` (default 120) of each other share a deduplication group; the highest-confidence alert is marked primary. Requests are limited to `GUNSHOT_RATE_LIMIT_PER_MINUTE` (default 60) per sensor. A successful ingestion returns `201` with the stored alert.

## Gunshot alert operations

Authorized users work with gunshot alerts at `/gunshots`. The dashboard shows primary, high-confidence alerts with live updates over server-sent events (SSE); history at `/gunshots/history` includes filters and lower-confidence or duplicate alerts. Administrators manage sensors and API keys at `/gunshot-sensors`, where they can rotate or revoke keys, view heartbeat/offline status, and send a test alert.

Alert transitions are enforced in `app/Enums/GunshotAlertStatus.php`:

| From | Allowed actions |
| --- | --- |
| New | Acknowledge, Mark false alarm |
| Acknowledged | Dispatch, Mark false alarm |
| Dispatched | Resolve, Mark false alarm |
| Resolved | None |
| False alarm | None |

Each action is transactional, checks the submitted `from_status`, and writes an audit entry. Investigators can dispatch, resolve, and dismiss alerts; police officers can view and acknowledge; judges have no gunshot access. Alerts can be linked to a visible existing case or can create a prefilled case with the alert coordinates and detection time; the case remains subject to the normal case-visibility rules.

The live dashboard uses `GET /gunshots/stream`, which requires an authenticated session and sends `gunshot-alert` events for primary, high-confidence alerts. The stream supports `Last-Event-ID` replay, heartbeats, periodic permission checks, and a per-user concurrent-stream cap. It is intended for development behind `php artisan serve`; in production, disable proxy buffering for this route (the response already sends `X-Accel-Buffering: no`). Gzip and `ob_gzhandler` output compression must remain disabled for this route because compression buffers break incremental SSE delivery. Tune the stream with the `GUNSHOT_STREAM_*` environment variables in `config/gunshot.php`.

To generate a demo detection without hardware, create a sensor first and run:

```bash
./scripts/simulate-gunshot.sh "<prefix>.<secret>" 9.0301 38.7401 0.92
```

The script posts one detection to `/api/v1/gunshots`; its optional arguments are latitude, longitude, confidence, and base URL. Test alerts created from the sensor administration screen are flagged `is_test` and display a test badge in the dashboard and history.

Existing installations should run `php artisan migrate` to add the `is_test` column and dashboard index used by alert operations.

## Roles and permissions

Roles are defined in `app/Enums/UserRole.php` and enforced through Gates in `app/Providers/AppServiceProvider.php` and policies in `app/Policies/`. Judge accounts are available for users who should not have case, evidence, people-management, or administrator permissions.

| Capability | Administrator | Investigator | Police Officer | Judge |
| --- | :---: | :---: | :---: | :---: |
| Access dashboard | Yes | Yes | Yes | Yes |
| View all cases | Yes | No | No | No |
| View assigned/created cases | Yes | Assigned only | Created only | No |
| Open new cases | Yes | No | Yes | No |
| Save investigation notes | Yes | Yes | No | No |
| Assign investigators | Yes | No | No | No |
| Record judgment | Yes | No | No | No |
| Close cases | Yes | No | No | No |
| Link/manage people and evidence on open cases | Yes | Assigned cases | Created cases | No |
| Release/dispose evidence | Yes | No | No | No |
| Create standalone suspects/victims | Yes | No | No | No |
| View and acknowledge gunshot alerts | Yes | Yes | Yes | No |
| Dispatch, resolve, or dismiss gunshot alerts | Yes | Yes | No | No |
| Manage gunshot sensors and API keys | Yes | No | No | No |
| Manage users and officer profiles | Yes | No | No | No |

Inactive users cannot log in. Administrators cannot deactivate or demote the last active administrator.

### Judge accounts and officer profile archival

Administrators can create and manage Judge accounts from the user administration screens. Judge accounts do not have an OfficerProfile, badge number, or active officer record.

When a user with an active OfficerProfile changes to Judge, the profile is archived with Laravel soft deletes instead of being permanently deleted. The archived profile keeps its historical officer details and keeps the badge number reserved. Changing the same user back to Police Officer or Investigator restores that archived profile instead of creating a second one.

Judge accounts can sign in and view the dashboard, but no judicial case workflow is implemented for them yet. They do not receive case, evidence, people-management, or administrator permissions.

The seeder creates `test@example.com` with password `password` and the default `police_officer` role. It does not create an administrator. After seeding, promote at least one user before using administrator-only features:

```bash
php artisan tinker --execute 'App\Models\User::where("email", "test@example.com")->update(["role" => "administrator"]);'
```

## Running checks

Run the complete test suite:

```bash
composer test
```

Equivalent direct commands:

```bash
php artisan test
vendor/bin/pest
```

Run a focused test file:

```bash
php artisan test --compact tests/Feature/ApplicationBrandingAndThemeTest.php
```

Format and check PHP code:

```bash
vendor/bin/pint
vendor/bin/pint --test
```

Build production assets:

```bash
npm run build
```

If a page reports a missing Vite manifest, run `npm run build` or start `npm run dev`.

## Project structure

- `app/Enums/`: role and domain status enums.
- `app/Http/Controllers/`: application, authentication, and API controllers.
- `app/Http/Requests/`: validation and authorization rules.
- `app/Policies/`: case, evidence, suspect, victim, prevention, and gunshot authorization.
- `resources/views/components/`: reusable UI components, logo, theme toggle, and status badges.
- `routes/web.php`: browser application routes.
- `routes/api.php`: sensor ingestion API routes.
- `tests/Feature/`: Pest feature coverage for workflows, permissions, validation, branding, theme, and ingestion behavior.

## License

This project is licensed under the MIT license, as declared in `composer.json`.
