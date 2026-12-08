# Amen Bible College – Backend + Web Admin

**One Laravel project** that contains:

1. **Web Admin panel** (browser, session login) – `/admin/...`
2. **Secure REST API v1** used by the two mobile apps – `/api/v1/...`
   - **Student App** → `/api/v1/student/...`
   - **Admin App** → `/api/v1/admin/...`

> ❗ No separate `admin/` and `backend/` folders. The web admin and the API live in the same Laravel codebase, share the same models, services, policies and database. Only the controllers and routes are split.

---

## 1. Business requirements (source of truth)

### Accounts
- Students **cannot sign up**. **Only admins create student accounts.**
- On creation the admin sets a temporary password; the student must change it on first login.
- Students who want an account or a course tap **Email** or **WhatsApp** in the app → this opens the mail app / WhatsApp with the college admin. No in-app registration or enrollment form.

### Courses
- Admin creates courses with a **duration value + unit** (e.g. `6 weeks`, `18 months`, `3 years`).
- Students can **see the list of published courses** and **which course(s) they are in**. Nothing else (no class schedule, no upcoming classes).
- **Only an admin can assign a course to a student** (create an enrollment). Students cannot enroll themselves.

### Payments (the core feature)
A student can pay in two ways:

| # | Payment route | Meaning |
|---|---|---|
| 1 | **Direct to Pastor** | Student gives the money to a pastor (cash / transfer). |
| 2 | **Switzerland Admin** | Student pays the Switzerland admin account directly. |

The student records the payment in the app (amount, date, reference, optional proof image).

**Status rules:**

| Internal status | Who sets it | What the STUDENT sees |
|---|---|---|
| `submitted` | Student (on create) | **Pending** |
| `received_by_pastor` | Admin (pastor role is deferred, see §3) | **Pending** ← *hidden: student never sees "received by pastor"* |
| `approved` | Admin only | **Approved** |
| `rejected` | Admin only | **Rejected** + reason |

- `received_by_pastor` is an **internal-only** status. The student keeps seeing *Pending* until an **admin** sets `approved` or `rejected`.
- **Only admins can change a payment's status.** Every change is written to a history/audit table.
- Push notifications go to the student **only** for student-visible changes (`approved` / `rejected`). Never for `received_by_pastor`.
- **Partial payments / instalments:** a student may submit several payments against the same enrollment. Each payment is approved or rejected on its own; the admin UI shows total approved vs. agreed fee. (Decision, see §16.)

### Admin convenience
- Student details must be reachable in **one tap/click** from anywhere: search bar on every admin page, and student name links everywhere (payments, enrollments, dashboard).

---

## 2. Tech stack

| Layer | Choice | Why |
|---|---|---|
| Framework | **Laravel 12** (PHP 8.3+) | One project for web + API |
| DB | **MySQL 8** (InnoDB, utf8mb4) | |
| API auth | **Laravel Sanctum** personal access tokens + **abilities** | Simple, secure, made for mobile apps |
| Web admin auth | Laravel session guard (cookie, CSRF) + optional **2FA (TOTP)** | |
| Web admin UI | **Blade + Tailwind CSS + Alpine.js** (Livewire optional for tables) | No separate SPA needed |
| Files | Laravel Storage, **private disk** (`storage/app/private`) or S3-compatible private bucket | Payment proofs are never public |
| Push | **FCM HTTP v1** via `kreait/laravel-firebase` | |
| Queue | `database` driver (Redis later) | Notifications, image processing |
| Tests | **Pest** | |
| Roles | **spatie/laravel-permission** | role + permission checks |
| Audit | Own `audit_logs` table (or `spatie/laravel-activitylog`) | |

---

## 3. Roles & permissions

| Role | Uses | Can do |
|---|---|---|
| `super_admin` | Web + Admin App | Everything, incl. managing admins & settings |
| `admin` | Web + Admin App | Students, courses, enrollments, payments, announcements |
| `pastor` *(deferred, phase 2, **not built in v1**)* | Web (limited) | See only payments routed **to them**, mark `received_by_pastor`. Cannot approve/reject. |
| `student` | Student App only | Read own data, create payments, change own password |

> **Decision (v1):** pastors do **not** log in. Admins mark `received_by_pastor` on the pastor's behalf. The data model (`payment_recipients.user_id`, `payments.status_changed_by`, `payments.mark_received_by_pastor` permission) already supports adding the `pastor` role later without a migration of existing data. The `/api/v1/pastor/*` endpoints and the `pastor` web login are **out of scope for v1**.

**Permission names** (spatie):
`students.view`, `students.create`, `students.update`, `students.deactivate`, `courses.manage`, `enrollments.manage`, `payments.view`, `payments.change_status`, `payments.mark_received_by_pastor`, `recipients.manage`, `announcements.manage`, `settings.manage`, `admins.manage`.

**Hard rule:** a token or session with role `student` can **never** reach `/api/v1/admin/*` or `/admin/*`, and admin tokens are never issued from the student login endpoint (and vice versa).

---

## 4. Project structure (single project)

```
amen-bible-college/
├── app/
│   ├── Enums/
│   │   ├── DurationUnit.php          # days|weeks|months|years
│   │   ├── PaymentRoute.php          # pastor|switzerland_admin
│   │   ├── PaymentStatus.php         # submitted|received_by_pastor|approved|rejected (+ forStudent())
│   │   ├── EnrollmentStatus.php      # active|completed|withdrawn
│   │   └── UserStatus.php            # active|inactive
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Web/Admin/            # Blade controllers (session)
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── StudentController.php
│   │   │   │   ├── EnrollmentController.php
│   │   │   │   ├── CourseController.php
│   │   │   │   ├── PaymentController.php
│   │   │   │   ├── PaymentRecipientController.php
│   │   │   │   ├── AnnouncementController.php
│   │   │   │   └── SettingController.php
│   │   │   └── Api/V1/
│   │   │       ├── Student/          # AuthController, ProfileController, CourseController,
│   │   │       │                     # EnrollmentController, PaymentController, ContactController,
│   │   │       │                     # AnnouncementController, DeviceController
│   │   │       └── Admin/            # AuthController, DashboardController, StudentController,
│   │   │                             # EnrollmentController, CourseController, PaymentController,
│   │   │                             # PaymentRecipientController, AnnouncementController
│   │   ├── Middleware/
│   │   │   ├── EnsureTokenAbility.php     # (or Sanctum's `abilities:` middleware)
│   │   │   ├── EnsureUserIsActive.php
│   │   │   ├── ForcePasswordChange.php
│   │   │   └── SecurityHeaders.php
│   │   ├── Requests/                 # FormRequest validation per action (Student/*, Admin/*)
│   │   └── Resources/
│   │       ├── Student/              # PaymentResource (hides internal status!), CourseResource…
│   │       └── Admin/                # full resources
│   ├── Models/                       # User, Student, Course, CourseModule, Enrollment,
│   │                                 # PaymentRecipient, Payment, PaymentProof,
│   │                                 # PaymentStatusHistory, Announcement, Device, Setting, AuditLog
│   ├── Policies/                     # StudentPolicy, PaymentPolicy, EnrollmentPolicy, CoursePolicy
│   ├── Services/                     # StudentService, EnrollmentService, PaymentService,
│   │                                 # ProofStorageService, NotificationService, AuditService
│   └── Notifications/                # PaymentApproved, PaymentRejected, AccountCreated, CourseAssigned
├── database/migrations | seeders | factories
├── resources/views/admin/            # Blade: layouts, dashboard, students, courses, payments…
├── routes/
│   ├── web.php                       # /admin/* (session + CSRF)
│   └── api.php                       # /api/v1/student/*, /api/v1/admin/*
├── tests/Feature/{Api/Student,Api/Admin,Web}
└── docs/                             # this file, Postman/OpenAPI collection
```

**Rule:** Controllers stay thin. All business logic (status changes, enrollment rules, notifications, audit) is in `app/Services/*` so the **web admin and admin API share exactly the same logic**.

---

## 5. Database schema

All tables have `id` (bigint PK, internal only) and `created_at/updated_at`. Tables exposed to apps also have a **`uuid`** (char 36, unique) – **APIs only ever expose UUIDs, never numeric IDs** (prevents ID guessing / IDOR).

### `users`
| column | type | notes |
|---|---|---|
| uuid | char(36) unique | |
| name | varchar(120) | |
| email | varchar(190) unique nullable | |
| phone | varchar(20) unique nullable | E.164, e.g. `+41791234567` |
| password | varchar | bcrypt/argon2id |
| status | enum(active, inactive) | inactive → cannot log in, tokens revoked |
| must_change_password | bool default true | set true on create / admin reset |
| last_login_at | timestamp null | |
| two_factor_secret | text null encrypted | web admins |
| created_by | FK users null | admin who created the account |

Role is assigned via spatie tables (`model_has_roles`).

### `students` (profile, 1:1 with users)
| column | type | notes |
|---|---|---|
| user_id | FK users unique | |
| student_code | varchar(30) unique | e.g. `ABC-2026-0142`, generated |
| date_of_birth | date null | |
| gender | enum null | |
| address | text null | |
| city, country | varchar null | |
| church_name | varchar null | |
| pastor_recipient_id | FK payment_recipients null | student's usual pastor (pre-selects in app) |
| photo_path | varchar null | private disk |
| admin_notes | text null | **never** sent to student API |

### `courses`
| column | type | notes |
|---|---|---|
| uuid | | |
| title | varchar(150) | |
| short_description | varchar(255) | |
| description | text | |
| duration_value | smallint unsigned | e.g. `18` |
| duration_unit | enum(days, weeks, months, years) | e.g. `months` |
| fee_amount | decimal(10,2) null | |
| fee_currency | char(3) default `CHF` | ISO 4217 |
| thumbnail_path | varchar null | public disk is OK for thumbnails |
| eligibility | text null | |
| status | enum(draft, published, archived) | students see `published` only |
| sort_order | int | |

Display helper: `"{$duration_value} {$duration_unit}"` with singular/plural (`1 month`, `6 weeks`).

### `course_modules`
`course_id`, `title`, `description` null, `sort_order`.

### `enrollments` (course assigned to student – **admin only**)
| column | type | notes |
|---|---|---|
| uuid | | |
| student_id | FK students | |
| course_id | FK courses | |
| start_date | date | |
| expected_end_date | date | auto = start + duration (editable) |
| status | enum(active, completed, withdrawn) | |
| agreed_fee | decimal(10,2) null | defaults to course fee, admin can override |
| currency | char(3) | |
| assigned_by | FK users | admin |
| notes | text null | admin only |
| unique(student_id, course_id, status=active) | | enforce in service: no duplicate active enrollment |

### `payment_recipients` (where money can be sent)
| column | type | notes |
|---|---|---|
| uuid | | |
| route | enum(pastor, switzerland_admin) | |
| name | varchar | e.g. "Pastor John – Zürich", "Amen Switzerland Office" |
| user_id | FK users null | reserved for the deferred pastor role; null in v1 |
| phone, email | varchar null | |
| payment_instructions | text | bank / TWINT / IBAN text shown to students |
| is_active | bool | |

### `payments`
| column | type | notes |
|---|---|---|
| uuid | | |
| student_id | FK students | |
| enrollment_id | FK enrollments null | which course it pays for |
| recipient_id | FK payment_recipients | |
| route | enum(pastor, switzerland_admin) | copied from recipient at create time |
| amount | decimal(10,2) | > 0 |
| currency | char(3) | |
| method | enum(cash, bank_transfer, twint, upi, other) | |
| reference | varchar(100) null | transaction ref / receipt no. |
| paid_on | date | ≤ today |
| student_note | varchar(500) null | |
| status | enum(submitted, received_by_pastor, approved, rejected) | **internal** |
| rejection_reason | varchar(500) null | shown to student only when rejected |
| admin_note | text null | never shown to student |
| status_changed_by | FK users null | |
| status_changed_at | timestamp null | |
| resubmission_of_id | FK payments null | when student resubmits after rejection |
| idempotency_key | char(36) unique null | from app header, prevents double submit |

Indexes: `(student_id, created_at)`, `(status)`, `(recipient_id, status)`.

### `payment_proofs`
`payment_id`, `disk`, `path` (random name, **no user input in filename**), `original_name`, `mime`, `size_bytes`, `sha256`, `width`, `height`. Max 3 per payment.

### `payment_status_histories` (immutable)
`payment_id`, `from_status`, `to_status`, `reason` null, `changed_by` FK users, `ip`, `created_at`. **No update/delete** – insert only.

### Others
- `announcements`: uuid, title, body, image_path null, audience (`all` | `course`), course_id null, publish_at, is_published, created_by.
- `devices`: user_id, fcm_token (unique), platform, app (`student|admin`), last_seen_at.
- `settings`: key/value – `contact_email`, `contact_whatsapp` (E.164), `contact_whatsapp_message`, `office_hours`, `college_name`, `allowed_currencies`, etc.
- `audit_logs`: actor_id, action (e.g. `payment.status_changed`, `student.created`, `enrollment.created`), subject_type, subject_id, old_values json, new_values json, ip, user_agent, created_at.
- `personal_access_tokens`: Sanctum default (+ `expires_at`).

---

## 6. Payment status logic (implement in `PaymentService`)

```
                         (pastor route only)
 submitted ──────────▶ received_by_pastor ─────┐
     │                                          ▼
     ├──────────────────────────────────▶  approved   (admin only)
     └──────────────────────────────────▶  rejected   (admin only, reason required)
```

Allowed transitions (anything else → `422`):

| From → To | Route | Who |
|---|---|---|
| submitted → received_by_pastor | pastor | admin (assigned pastor in phase 2) |
| submitted → approved / rejected | any | admin |
| received_by_pastor → approved / rejected | pastor | admin |
| approved → rejected, rejected → approved | any | **super_admin only**, reason required (correction) |

```php
// app/Enums/PaymentStatus.php
enum PaymentStatus: string {
    case Submitted = 'submitted';
    case ReceivedByPastor = 'received_by_pastor';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /** The ONLY status a student may ever see. */
    public function forStudent(): string {
        return match ($this) {
            self::Submitted, self::ReceivedByPastor => 'pending',
            self::Approved => 'approved',
            self::Rejected => 'rejected',
        };
    }

    public function isStudentVisibleChange(self $to): bool {
        return $this->forStudent() !== $to->forStudent();
    }
}
```

`PaymentService::changeStatus(Payment $p, PaymentStatus $to, User $actor, ?string $reason, ?string $adminNote)`:
1. Authorize (`PaymentPolicy::changeStatus`).
2. Validate the transition against the table above; `rejected` requires `reason`.
3. DB transaction + `lockForUpdate()` on the payment row (prevents two admins racing).
4. Update payment, insert `payment_status_histories`, write `audit_logs`.
5. **After commit:** if `from->isStudentVisibleChange(to)` → queue push + in-app notification to the student. Otherwise (e.g. → `received_by_pastor`) → **no notification**.

---

## 7. API conventions

- Base URL: `https://api.<domain>/api/v1` (or `https://<domain>/api/v1`). **HTTPS only.**
- Headers from apps: `Accept: application/json`, `Authorization: Bearer <token>`, `X-App: student|admin`, `X-App-Version: 1.0.0`, `Idempotency-Key: <uuid>` on POSTs that create payments.
- JSON, `snake_case` keys, dates ISO-8601 (`2026-11-24`, `2026-11-24T18:21:00+05:30`), money as **string** decimals (`"120.00"`) + `currency`.
- Pagination: `?page=1&per_page=20` (max 50). Response:

```json
{
  "data": [ ... ],
  "meta": { "current_page": 1, "per_page": 20, "total": 134, "last_page": 7 }
}
```

- Errors (always this shape):

```json
{
  "message": "The given data was invalid.",
  "code": "validation_error",
  "errors": { "amount": ["The amount must be greater than 0."] }
}
```

| HTTP | code | When |
|---|---|---|
| 401 | `unauthenticated` | missing/expired token → app logs out |
| 403 | `forbidden` / `password_change_required` / `account_inactive` | |
| 404 | `not_found` | also used when the resource exists but isn't yours (don't leak existence) |
| 409 | `duplicate_request` | same Idempotency-Key reused |
| 422 | `validation_error` / `invalid_status_transition` | |
| 429 | `too_many_requests` | rate limit |
| 500 | `server_error` | never return stack traces |

---

## 8. Student API – `/api/v1/student` (token ability: `student`)

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/auth/login` | `{login (email or phone), password, device_name}` → token. Rejects non-students. |
| POST | `/auth/logout` | Revoke current token |
| PUT | `/auth/password` | `{current_password, password, password_confirmation}` – clears `must_change_password`, revokes **other** tokens |
| GET | `/me` | Profile (name, student_code, email, phone, address, photo_url) |
| GET | `/courses` | All **published** courses, each with `is_enrolled: bool` |
| GET | `/courses/{uuid}` | Course detail + modules + `is_enrolled` |
| GET | `/enrollments` | **My courses** (course, start, expected end, status) |
| GET | `/contact` | Admin email + WhatsApp number + prefilled message (for "Contact to enroll") |
| GET | `/payment-recipients` | Active recipients grouped by route, with instructions |
| GET | `/payments` | My payments (paginated, `status` = student status only) |
| POST | `/payments` | Create payment (multipart, see below) |
| GET | `/payments/{uuid}` | My payment detail |
| GET | `/payments/{uuid}/proofs/{proof_uuid}` | Returns a **temporary signed URL** (5 min) to view my proof |
| GET | `/announcements` | Published announcements for me |
| GET | `/notifications` | In-app notifications (paginated) · `POST /notifications/read-all` |
| POST | `/devices` | Register FCM token · `DELETE /devices/{token}` on logout |

**There is deliberately no endpoint for:** sign-up, enrolling in a course, editing payment status, or editing a submitted payment.

### `POST /student/payments` (multipart/form-data)
| field | rules |
|---|---|
| route | required, `pastor` \| `switzerland_admin` |
| recipient_uuid | required, must be an **active** recipient whose route matches |
| enrollment_uuid | nullable, must be **my** active enrollment |
| amount | required, decimal > 0, ≤ 100000 |
| currency | required, in allowed list (`CHF, EUR, INR` from settings) |
| method | required, enum |
| reference | nullable, max 100, `[A-Za-z0-9\-_/ ]` |
| paid_on | required, date, ≤ today, ≥ today-365 |
| note | nullable, max 500 |
| proofs[] | **optional if `method = cash`, required for all other methods**; up to 3 files; `jpg, jpeg, png, webp, pdf`; ≤ 5 MB each |
| resubmission_of_uuid | nullable, must be **my** payment with status `rejected` |

Rate limit: 10 payment creations / hour / student.

### Student payment resource (what the app receives)

```json
{
  "uuid": "6f1c…",
  "route": "pastor",
  "recipient": { "uuid": "a1…", "name": "Pastor John – Zürich" },
  "course": { "uuid": "c9…", "title": "Diploma in Theology" },
  "amount": "120.00",
  "currency": "CHF",
  "method": "cash",
  "reference": null,
  "paid_on": "2026-11-20",
  "status": "pending",
  "status_label": "Pending verification",
  "rejection_reason": null,
  "proofs": [ { "uuid": "p1…", "mime": "image/jpeg" } ],
  "submitted_at": "2026-11-20T10:42:00+01:00",
  "decided_at": null
}
```

> `recipient.name` is the **only** pastor information the student sees (name only, no phone/email/user id).
>
> `Student\PaymentResource` **must** build `status` with `$payment->status->forStudent()` and must **never** include `admin_note`, `status_changed_by`, history, or the raw status. `decided_at` is only set for approved/rejected. Cover this with a test (see §13).

---

## 9. Admin API – `/api/v1/admin` (token ability: `admin`)

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/auth/login` | Only `super_admin` / `admin`. Optional 2FA step: `POST /auth/2fa` |
| POST | `/auth/logout` · GET `/me` · PUT `/auth/password` | |
| GET | `/dashboard` | Counts: students (active/inactive), active enrollments, payments by status (incl. `received_by_pastor`), recent activity |
| GET | `/search?q=` | **Global quick search** → students (name, code, phone, email) + payments (reference) |
| GET | `/students` | Filters: `q, status, course_uuid, has_pending_payment`, sort |
| POST | `/students` | **Create student account** (admin only). Returns student + one-time temp password (shown once) |
| GET | `/students/{uuid}` | **Full student details in one call**: profile, enrollments, payments (internal status), totals paid/pending, audit trail |
| PUT | `/students/{uuid}` | Update profile |
| PATCH | `/students/{uuid}/status` | `{status: active\|inactive}` – inactive revokes all tokens |
| POST | `/students/{uuid}/reset-password` | Generates new temp password, sets `must_change_password` |
| POST | `/students/{uuid}/enrollments` | **Assign course** `{course_uuid, start_date, agreed_fee?, notes?}` |
| PATCH | `/enrollments/{uuid}` | Change status/dates/fee |
| GET/POST | `/courses` | List / create `{title, short_description, description, duration_value, duration_unit, fee_amount, fee_currency, eligibility, status, modules[]}` |
| GET/PUT/DELETE | `/courses/{uuid}` | Delete only if no enrollments (otherwise archive) |
| PATCH | `/courses/{uuid}/status` | draft/published/archived |
| GET | `/payments` | Filters: `status` (all 4 internal), `route, recipient_uuid, student_uuid, course_uuid, from, to, q` |
| GET | `/payments/{uuid}` | Full detail + proofs + status history |
| PATCH | `/payments/{uuid}/status` | `{status, reason?, admin_note?}` – runs `PaymentService::changeStatus` |
| GET | `/payments/{uuid}/proofs/{proof_uuid}` | Signed URL |
| CRUD | `/payment-recipients` | Pastors + Switzerland admin account & their instructions |
| CRUD | `/announcements` | |
| GET/PUT | `/settings/contact` | email, WhatsApp number, prefilled message, office hours (super_admin) |

### Create student – request/response
```json
// POST /api/v1/admin/students
{
  "name": "Joshua Benjamin",
  "email": "joshua.b@email.com",
  "phone": "+41791234567",
  "date_of_birth": "2000-01-09",
  "address": "Bahnhofstrasse 1, 8001 Zürich",
  "church_name": "Amen Church Zürich",
  "pastor_recipient_uuid": "a1…",
  "course_uuid": "c9…",            // optional: assign course immediately
  "start_date": "2027-01-10",
  "send_credentials": { "email": true, "sms": false }
}
```
```json
// 201
{
  "data": { "uuid": "…", "student_code": "ABC-2026-0149", "name": "Joshua Benjamin", "status": "active" },
  "temporary_password": "Kq7#p2Lx9w"   // returned ONCE; never stored in plain text, never logged
}
```

### Change payment status
```json
// PATCH /api/v1/admin/payments/{uuid}/status
{ "status": "received_by_pastor", "admin_note": "Pastor John confirmed cash on 21 Nov" }
{ "status": "approved" }
{ "status": "rejected", "reason": "Amount does not match the course fee." }
```

### Pastor endpoints — **deferred (phase 2, not in v1)**
Only built if the `pastor` role is enabled later – ability `pastor`:

| GET | `/api/v1/pastor/payments` | Only payments where `recipient.user_id = me` |
|---|---|---|
| PATCH | `/api/v1/pastor/payments/{uuid}/received` | submitted → received_by_pastor only |

---

## 10. Routes skeleton

```php
// routes/api.php
Route::prefix('v1')->group(function () {

    // ---------- STUDENT ----------
    Route::prefix('student')->group(function () {
        Route::post('auth/login', [Student\AuthController::class, 'login'])
            ->middleware('throttle:login');

        Route::middleware(['auth:sanctum', 'abilities:student', 'active', 'role:student'])->group(function () {
            Route::post('auth/logout', [Student\AuthController::class, 'logout']);
            Route::put('auth/password', [Student\AuthController::class, 'changePassword']);

            Route::middleware('password.changed')->group(function () {
                Route::get('me', [Student\ProfileController::class, 'show']);
                Route::get('courses', [Student\CourseController::class, 'index']);
                Route::get('courses/{course:uuid}', [Student\CourseController::class, 'show']);
                Route::get('enrollments', [Student\EnrollmentController::class, 'index']);
                Route::get('contact', Student\ContactController::class);
                Route::get('payment-recipients', [Student\PaymentController::class, 'recipients']);
                Route::get('payments', [Student\PaymentController::class, 'index']);
                Route::post('payments', [Student\PaymentController::class, 'store'])->middleware('throttle:payments');
                Route::get('payments/{payment:uuid}', [Student\PaymentController::class, 'show']);
                Route::get('payments/{payment:uuid}/proofs/{proof:uuid}', [Student\PaymentController::class, 'proof']);
                Route::get('announcements', [Student\AnnouncementController::class, 'index']);
                Route::post('devices', [Student\DeviceController::class, 'store']);
                Route::delete('devices/{token}', [Student\DeviceController::class, 'destroy']);
            });
        });
    });

    // ---------- ADMIN ----------
    Route::prefix('admin')->group(function () {
        Route::post('auth/login', [Admin\AuthController::class, 'login'])->middleware('throttle:login');

        Route::middleware(['auth:sanctum', 'abilities:admin', 'active', 'role:super_admin|admin', 'password.changed'])
            ->group(function () {
                // dashboard, search, students, enrollments, courses, payments, recipients, announcements, settings
            });
    });
});
```

```php
// routes/web.php
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Web\Admin\AuthController::class, 'show'])->name('login');
    Route::post('login', [Web\Admin\AuthController::class, 'login'])->middleware('throttle:login');
    Route::middleware(['auth', 'active', 'role:super_admin|admin', '2fa', 'password.changed'])->group(function () {
        // resource routes → same Services as the API
        // (add |pastor to the role list only when the phase-2 pastor role is built)
    });
});
```

Scoped bindings: student routes resolve `{payment:uuid}` and then `PaymentPolicy::view` checks `payment->student_id === auth()->user()->student->id` → otherwise **404** (not 403).

---

## 11. Security checklist (must-have before going live)

### Authentication & sessions
- [ ] Passwords hashed with **argon2id** (`config/hashing.php`) or bcrypt cost ≥ 12.
- [ ] Password rules: min 8, mixed case + number, `Password::uncompromised()`.
- [ ] Temp password generated with `Str::password(12)`, shown once, **never logged**, `must_change_password = true`.
- [ ] Separate login endpoints per app; token abilities `['student']` / `['admin']` (and `['pastor']` in phase 2). Admin endpoints check **ability AND role**.
- [ ] Sanctum token expiry: student 30 days, admin 12 hours (`expires_at`). Logout revokes the current token; password change revokes all others; deactivation revokes all.
- [ ] Login throttling: 5 attempts / minute per (login + IP), lockout message must not reveal whether the account exists.
- [ ] Web admin: session cookie `Secure`, `HttpOnly`, `SameSite=Lax`, session regenerate on login, idle timeout 30 min, **TOTP 2FA** for admins (strongly recommended).

### Authorization
- [ ] Every controller action uses a **Policy** or `Gate` (`$this->authorize(...)`). No "trust the app" logic.
- [ ] Students only ever query through `auth()->user()->student->payments()` etc. (scoping prevents IDOR).
- [ ] Only `admin/super_admin` can: create students, assign courses, change payment status. Enforced in **policy + service** (defence in depth).
- [ ] Public IDs are UUIDs; numeric IDs never leave the server.

### Input & output
- [ ] All input through **FormRequests**; `$fillable` on every model (no `$guarded = []`).
- [ ] API Resources for every response – never `return $model;`.
- [ ] Student resources strip internal fields (`admin_note`, raw `status`, history, `admin_notes`).
- [ ] Blade: always `{{ }}` (escaped). No `{!! !!}` on user content.
- [ ] Eloquent / query builder only – no raw SQL with string concatenation.

### File uploads (payment proofs)
- [ ] Validate `mimes` **and** real MIME via `finfo` (`mimetypes:image/jpeg,image/png,image/webp,application/pdf`), max 5 MB, max 3 files.
- [ ] Re-encode images server-side (Intervention Image) → strips EXIF/GPS and any embedded payloads.
- [ ] Store on **private** disk with random filename (`Str::uuid().'.jpg'`), store `sha256`.
- [ ] Serve only via **temporary signed URLs** (5 min) after policy check. Never a public `/storage` link.
- [ ] Upload directory has no execute permission; web server never serves `storage/app/private`.

### Transport & headers
- [ ] HTTPS only (HSTS `max-age=31536000; includeSubDomains`). Redirect HTTP → HTTPS.
- [ ] `SecurityHeaders` middleware: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, CSP for web admin.
- [ ] CORS: API doesn't need browser CORS (mobile apps). Restrict `allowed_origins` to the admin domain only.
- [ ] `APP_DEBUG=false` in production; generic 500 messages; errors to log / Sentry.

### Rate limiting (`AppServiceProvider::boot`)
```php
RateLimiter::for('login', fn ($r) => Limit::perMinute(5)->by(strtolower($r->input('login')).'|'.$r->ip()));
RateLimiter::for('api', fn ($r) => Limit::perMinute(60)->by($r->user()?->id ?: $r->ip()));
RateLimiter::for('payments', fn ($r) => Limit::perHour(10)->by($r->user()->id));
```

### Data integrity & audit
- [ ] Status changes in DB transactions with `lockForUpdate()`.
- [ ] `Idempotency-Key` header on `POST /payments` → unique column; replay returns the original response.
- [ ] `payment_status_histories` + `audit_logs` are insert-only (no update/delete routes; DB user can be restricted).
- [ ] Soft-delete students (`deleted_at`), never hard delete financial records.

### Secrets & ops
- [ ] `.env` never committed; `APP_KEY` set; FCM service-account JSON outside web root.
- [ ] Daily DB backup + weekly restore test; backups encrypted.
- [ ] `composer audit` in CI; keep Laravel patched.
- [ ] Log admin logins and failed logins with IP.

---

## 12. Web admin panel – pages

Layout: left sidebar (Dashboard, Students, Courses, Payments, Recipients, Announcements, Settings), top bar with **global search** (students by name/code/phone, payments by reference) → opens the student page directly.

| Page | Key features |
|---|---|
| Login (+2FA) | Email/password, TOTP code |
| Dashboard | Cards: total/active students, active enrollments, payments **Submitted**, **Received by pastor**, **Approved this month**, **Rejected**. Lists: latest payments needing action |
| Students list | Search, filters (status, course, pending payment), columns: code, name, phone, course(s), last payment status. Row click → details |
| **Add student** | Form (profile + optional course + start date). On save → modal showing temp password **once** + "Copy" + "Send via WhatsApp / Email" |
| **Student details** (one page, tabs not needed) | Header: name, code, status, quick actions (Call, WhatsApp, Email, Reset password, Deactivate). Sections: Profile · Courses (assign course button) · Payments (all, with internal status & quick status buttons) · Activity log |
| Assign course | Modal from student page: course, start date (end auto-calculated from duration), agreed fee |
| Courses | List + Add/Edit: title, descriptions, **duration value + unit (days/weeks/months/years)**, fee + currency, modules (drag to reorder), eligibility, status |
| Payments | Tabs: Submitted · Received by pastor · Approved · Rejected · All. Filters: route, pastor, course, date range. Bulk "mark received by pastor" |
| Payment detail | Proof viewer (zoom), student link, amount vs agreed fee (with total approved so far, for instalments), history timeline, status buttons: **Received by pastor** (pastor route only) / **Approve** / **Reject (reason)** |
| Recipients | Pastors and Switzerland admin account, payment instructions text, active toggle |
| Announcements | CRUD, audience (all / course), publish date |
| Settings | Contact email, WhatsApp number, prefilled WhatsApp text, office hours, currencies, admin users (super_admin) |

---

## 13. Tests (Pest) – minimum set

```
tests/Feature/Api/Student/
  LoginTest                 – admin credentials rejected on student login
  CannotSignUpTest          – no register route exists (404)
  CoursesTest               – only published; is_enrolled correct
  PaymentCreateTest         – validation, proof required unless cash, idempotency, rate limit
  PaymentVisibilityTest     – ⭐ status received_by_pastor is returned as "pending"; admin_note never present
  PaymentIdorTest           – student A gets 404 for student B's payment/proof
tests/Feature/Api/Admin/
  StudentCreateTest         – only admin; temp password returned once; must_change_password
  AssignCourseTest          – only admin; no duplicate active enrollment; end date = start + duration
  PaymentStatusTest         – allowed/forbidden transitions; reason required for reject; history row written
  NotificationTest          – push sent on approved/rejected; NOT on received_by_pastor
  StudentTokenOnAdminApi    – student token → 403 on every /admin route
tests/Feature/Web/
  AdminAuthTest, CsrfTest, StudentPageTest
```

---

## 14. Environment

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://admin.example.org
DB_CONNECTION=mysql
SANCTUM_STUDENT_TOKEN_DAYS=30
SANCTUM_ADMIN_TOKEN_HOURS=12
FILESYSTEM_PRIVATE_DISK=private
FIREBASE_CREDENTIALS=/secure/path/firebase.json
QUEUE_CONNECTION=database
ALLOWED_CURRENCIES=CHF,EUR,INR
SESSION_SECURE_COOKIE=true
```

Seeder: 1 `super_admin` (password from env, forced change), roles & permissions, 5 courses (Bachelor of Theology, Diploma in Theology, Certificate in Ministry, Certificate in Lay Leadership, Certificate in Youth Ministry) as **draft** with placeholder durations/fees, one "Switzerland Admin" recipient.

---

## 15. Build order

1. Laravel install, MySQL, Sanctum, spatie/permission, Pest, security headers middleware.
2. Migrations + models + enums + factories + seeders.
3. Services: `StudentService`, `EnrollmentService`, `PaymentService` (+ tests for status logic **first**).
4. Web admin: auth (+2FA), students, add student, student details, courses, assign course.
5. Web admin: payments + status changes, recipients, settings.
6. Admin API (reuses services) + Postman/OpenAPI collection.
7. Student API + proof upload + signed URLs.
8. FCM notifications + announcements.
9. Security checklist pass, backups, deploy (HTTPS, queue worker via Supervisor, scheduler cron).

---

## 16. Decisions on the open questions

| # | Question | Decision | Effect on the spec |
|---|---|---|---|
| 1 | **Pastor login** – do pastors log in to mark "received"? | **No. The admin always marks `received_by_pastor`.** The `pastor` role and `/api/v1/pastor/*` endpoints are deferred to phase 2. | §3, §9, §10, §11 updated. Schema keeps `payment_recipients.user_id` so phase 2 needs no data migration. |
| 2 | **Currencies** | **CHF, EUR and INR** (default CHF). Configurable via `ALLOWED_CURRENCIES` / settings. | §8 currency rule, §14 env. |
| 3 | **Proof required for cash to a pastor?** | **Optional for cash, required for every other method** (bank transfer, TWINT, UPI, other). | §8 `proofs[]` rule. |
| 4 | **Student sees which pastor they paid?** | **Yes, name only** (`recipient.name`); no contact details or user id. | §8 resource note. |
| 5 | **Empty point 4 under payments** (partial payments, instalments, receipts PDF)? | **Partial payments / instalments: supported** – multiple payments per enrollment, each approved/rejected independently, admin sees total approved vs. agreed fee. **Receipt PDFs: not in v1** (revisit after launch). No other missing requirement was identified. | §1, §12. |

> If any decision above is wrong, change it here first, then update the sections listed in the last column.

---

## 17. Change log

**Recipients removed (supersedes §5 `payment_recipients`, §8 `/payment-recipients`, §9 recipients CRUD, §12 Recipients page).**
There is no payment-recipient entity any more. A payment keeps its `route` (`pastor` | `switzerland_admin`);
for the pastor route the student types the pastor's name (`payments.pastor_name`, required when `route = pastor`),
which is what decision #4 ("student sees which pastor, name only") now means.
There are no how-to-pay settings either (removed later); the student app shows its own payment guidance.
`students.pastor_recipient_id` and the `recipients.manage` permission were dropped.

**Web admin restyled** in a warm, editorial look (cream surface, serif headings, clay accent, light/dark by system setting).

**Three payment routes (supersedes the two routes in §1/§5).** `payments.route` is now one of
`country_admin` (Country level admin), `pastor` (Direct to pastor) or `account` (Account). `switzerland_admin` no longer exists.
`pastor_name` is required only for `pastor`; "received by pastor" is only allowed on the pastor route.
Auto-created course-fee rows have no route (shown as "Course fee"). The admin Payments page filters by route and status.
