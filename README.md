# Amen Bible College – Backend + Web Admin

Laravel 12 (PHP 8.3+) · one project: web admin (`/admin`) + REST API v1 (`/api/v1/student`, `/api/v1/admin`).
Spec: [docs/01_BACKEND_AND_WEB_ADMIN.md](docs/01_BACKEND_AND_WEB_ADMIN.md)

## Setup

```bash
composer install
cp .env.example .env && php artisan key:generate
# create the MySQL database named in DB_DATABASE, set DB_* and SUPER_ADMIN_PASSWORD in .env
php artisan migrate --seed
php artisan serve
php artisan queue:work      # notifications are queued
```

Log in at `/admin/login` with `SUPER_ADMIN_EMAIL` / `SUPER_ADMIN_PASSWORD`; you are forced to change the password on first login.

## Tests

```bash
vendor/bin/pest      # uses in-memory SQLite (needs pdo_sqlite)
```

## Status vs. the spec

Built: schema, enums, services (`PaymentService` status rules, `StudentService`, `EnrollmentService`), student API, admin API,
signed proof URLs, in-app notifications, security headers, rate limits, token abilities + role checks, web admin
(login + 2FA challenge, dashboard, global search, students, assign course, courses, payments + status changes), Pest suite from §13.

Not built yet:

- TOTP 2FA *enrolment* UI (the login challenge exists; `users.two_factor_secret` must be set for now).
- FCM push is wired but needs `FIREBASE_CREDENTIALS`; untested against real Firebase.
- OpenAPI/Postman collection, "send credentials" email/SMS, bulk "mark received", payment filters UI beyond status tabs.
- Pastor role and `/api/v1/pastor/*` (deferred to phase 2 by decision, spec §16).

## Deploying to Vercel (container)

The repo ships `Dockerfile`, `Caddyfile`, `.dockerignore` and `vercel.json` (FrankenPHP in a container-backed Vercel Function).
Vercel's guide: https://vercel.com/kb/guide/laravel-php-with-docker

Needs outside the container (it has no durable disk and no local MySQL):

- a hosted **MySQL** (set `DB_*`), and run migrations from your own machine: `php artisan migrate --force --seed`
- an **S3-compatible bucket** for payment proofs: `FILESYSTEM_PRIVATE_DISK=s3`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET`, `AWS_DEFAULT_REGION`, `AWS_ENDPOINT`, `AWS_USE_PATH_STYLE_ENDPOINT=true`
- `APP_KEY` (`php artisan key:generate --show`), `APP_URL`, `SESSION_SECURE_COOKIE=true`, `ALLOWED_CURRENCIES`, and a **strong** `SUPER_ADMIN_PASSWORD`

Sessions and cache default to the database; for speed set `SESSION_DRIVER`/`CACHE_STORE` (e.g. redis) and `DB_PERSISTENT=true` in Vercel. Jobs run inline (`QUEUE_CONNECTION=sync`). Caches are built at container start by `docker-entrypoint.sh` (not at build time, env vars are needed).
Check that a 5 MB screenshot upload works: Vercel Functions limit request bodies to 4.5 MB by default.
