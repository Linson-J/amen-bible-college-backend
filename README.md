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
