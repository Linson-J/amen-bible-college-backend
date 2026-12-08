# Amen Bible College – Admin Mobile App

Phone app for college staff (principal, admins). It talks only to the **Admin API** of the Laravel backend in this repo
(`/api/v1/admin/*`, spec: [01_BACKEND_AND_WEB_ADMIN.md](01_BACKEND_AND_WEB_ADMIN.md)).
The student app has its own file (`03_STUDENT_APP.md`, next).

- **Design source:** the "Admin app" row of the design canvas *Amen Bible College – Student & Admin apps*.
  Six admin screens, each 390 × 844.
- **Who signs in:** `super_admin` and `admin` only. Students can never sign in here (the API rejects them).
- **Main job of the app:** see what is waiting, **check a payment screenshot, approve or reject it**, and keep the course list up to date.
  Student accounts are created on the **web admin** (see §10, "Not in the design").

---

## 1. Tech stack (recommended, swappable)

| Concern | Choice | Notes |
|---|---|---|
| Framework | **Flutter 3** (Dart) | iOS + Android from one code base. Any framework works; this spec is about screens and API calls. |
| State | Riverpod | |
| HTTP | Dio + interceptors | Auth header, error mapping, 401 handling |
| Token storage | `flutter_secure_storage` | Keychain / Keystore. **Never** SharedPreferences. |
| Images | `cached_network_image` + `photo_view` | Screenshot viewer with zoom |
| Push | `firebase_messaging` (FCM) | Registers the device with the backend (see §8) |
| Fonts | Figtree, Spectral, Noto Sans Tamil | Same as the design (Google Fonts) |
| Min OS | Android 8 / iOS 15 | |

### Folder layout

```
lib/
├── core/            # api_client.dart, auth_store.dart, errors.dart, money.dart, theme/
├── features/
│   ├── auth/        # login, change_password
│   ├── home/        # dashboard
│   ├── approvals/   # list, detail
│   ├── courses/     # list, form
│   └── profile/
├── widgets/         # AppButton, StatusChip, MoneyText, TabBarRibbon, EmptyState …
└── main.dart
```

---

## 2. Design system (taken from the canvas)

### Colours

| Token | Hex | Used for |
|---|---|---|
| `navy` | `#14224A` | Login hero, home hero card, primary button, avatar |
| `ink` | `#0F1B3D` | Body text, headings |
| `blue` | `#1F3A93` | Links, active tab, "Add course" button |
| `gold` | `#E9C46A` | Big number on navy, ring around logo/avatar |
| `gold-dark` | `#C9971C` | Greeting "வணக்கம்", focus ring |
| `bg` | `#F6F7FB` | Screen background |
| `surface` | `#FFFFFF` | Lists, cards, inputs, tab bar |
| `line` | `#E1E5EF` | Dividers, card borders |
| `input-border` | `#C9CFDD` | Text field border |
| `muted` | `#5B6478` | Secondary text, inactive icons |
| `placeholder` | `#7A8296` | Input placeholder |
| `segment-track` | `#E8EBF3` | Behind the Pending / Approved / Rejected tabs |
| `green` / `green-soft` | `#1E7A4C` / `#E3F3EA` | Approve, "Active" chip |
| `red` / | `#B42318` | Reject, sign-out, tab "ribbon" marker |
| `pending-bg` / `pending-fg` | `#FDF1D6` / `#7A4F00` | "Pending" chip |
| `draft-bg` | `#ECEEF4` (text `muted`) | "Draft" chip |
| `screenshot-bg` | `#DDE2EE` | Panel behind the payment screenshot |

### Type

| Role | Font | Size / weight |
|---|---|---|
| Screen title (H1) | **Spectral** | 26 / 600 (login hero 30 / 600) |
| Section title (H2) | Spectral 24 / 600 on login, **Figtree** 15 / 700 elsewhere | |
| Money, big numbers | Spectral | 19–24 / 700 (hero count 48 / 700) |
| Course name in list | Spectral | 18 / 600 |
| Body | **Figtree** | 15 / 400, line-height 1.45 |
| Labels | Figtree | 13 / 600 |
| Secondary text | Figtree | 13–14 / 400, `muted` |
| Tab label | Figtree | 12 / 500 (active 700) |
| Tamil greeting | Noto Sans Tamil | 15 / 600 |

### Shape, spacing, touch

- Screen side padding **22**. Card radius **18**. Buttons radius **12**, height **52** (small header button **44**). Inputs: height **48**, radius **10**, 1 px `input-border`.
- Chip: height 24, radius 999, text 12 / 700. Segmented control: radius 12 inside, 9 for the active pill.
- Minimum touch target **44 × 44**. Focus ring: 3 px `gold-dark`, offset 2.
- Phone frame radius 28 (preview only). No fake status bar.
- **Icons:** 1.8 px stroke line icons, 22 px in the tab bar, 20 px inside buttons (home, book, inbox-tray, person, bell, lock, building, card, people, eye, back-chevron, zoom, plus, check, logout). Never emoji.

### Signature element: the tab ribbon

The active bottom-tab shows a small **red bookmark ribbon** (14 × 20) hanging from the top edge of the bar, above the icon.
Active tab text/icon: `blue`, weight 700. Inactive: `muted`, weight 500. Bar: white, 1 px top `line`, 64 px high plus 18 px bottom inset.

### Components to build once

`PrimaryButton` (navy, white text) · `OnNavyButton` (white on navy) · `DangerOutlineButton` (white, 1.5 px red border, red text) ·
`ApproveButton` (green) · `AddButton` (blue, plus icon) · `TextField` (label above, 48 px) · `PasswordField` (eye toggle, 40 px hit area) ·
`StatusChip` (Pending / Approved / Rejected / Active / Draft) · `ListRow` (divider-separated, chevron) · `SegmentedTabs` ·
`StatStrip` (3 columns with vertical dividers) · `BottomTabBar` (+ ribbon) · `KeyValueRow` (label left, bold value right, divider) · `ScreenshotPanel`.

---

## 3. Navigation map

```
Login ──► (signed in)
           ├─ Home ──► Approvals (Review payments)
           ├─ Courses ──► (Add course) / (Edit course)
           ├─ Approvals ──► Approval detail ──► (Approve | Reject) ──► back to Approvals
           └─ Profile ──► Change password · College details · Notifications · Sign out
```

- Bottom tabs on every signed-in screen: **Home · Courses · Approvals · Profile**.
- Approval detail and forms are pushed screens: no tab bar, back chevron top-left.
- Cold start: if a valid token exists in secure storage → Home, else Login.

---

## 4. Screens, and the API call behind each

All calls use the base URL `https://<domain>/api/v1/admin` (see §5 for headers and errors).

### 4.1 Admin sign in — `admin-login`

**Layout:** navy hero (44 top padding) with the college logo in a 156 px white circle ringed in gold, "Amen Bible College" (Spectral 30, white),
"Staff sign-in" (gold). Below, a white-on-`bg` sheet with rounded top (28) overlapping the hero by 28:
Tamil greeting **வணக்கம்**, "Welcome back" (Spectral 24), field **Email or phone number**, field **Password** (eye button), link **Forgot password?**
(right aligned), navy **Sign in** button, footer "Access is given by the college office."

| Action | Call | Notes |
|---|---|---|
| Sign in | `POST /auth/login` `{ login, password, device_name }` | `login` = email **or** phone. `device_name` e.g. `"Pixel 8"`. Response: `{ token, token_type, expires_at, must_change_password, user:{uuid,name} }` |
| After success | store `token` + `expires_at` in secure storage; `GET /me`; register FCM token (§8) | Admin tokens live **12 hours** |
| `must_change_password = true` | go to Change password and block everything else | The API answers `403 password_change_required` on all other routes until changed |
| Forgot password? | Show a dialog: "Ask the college office to reset it." | The backend has **no self-service reset** (see §9) |

Errors: `401 unauthenticated` → show "These details don't match our records" (never say which part is wrong).
`403 account_inactive` → "This account is switched off." `429` → "Too many tries. Wait a minute." (5 tries per minute.)
Disable the button while the request runs; keep the typed email after a failure; clear the password.

### 4.2 Admin home — `admin-home`

**Layout (top → bottom):**
1. Header: logo 40 px, user name (Figtree 18 / 700), role line (13, muted), round **bell** button (44) on the right.
2. **Hero card** (navy, radius 18, red ribbon at top-right): big gold number = payments waiting (Spectral 48), text "payments are waiting for your approval", white button **Review payments** → Approvals (Pending tab).
3. **StatStrip** with 3 cells: **Students · Courses · This month** (Spectral 24 numbers, 13 muted labels).
4. **Recent activity** (H2 15 / 700): rows of one sentence (name in bold) + relative time ("10 min ago", "1 hour ago", "Yesterday").
5. Bottom tab bar, **Home** active.

**Data:** `GET /dashboard` →

```json
{ "data": {
  "students": { "active": 248, "inactive": 3 },
  "active_enrollments": 120,
  "payments": { "submitted": 4, "received_by_pastor": 2, "approved": 80, "rejected": 5 },
  "approved_this_month": 17,
  "recent_activity": [ { "action": "payment.created", "actor": "Esther Mary", "at": "2026-11-18T10:42:00+01:00" } ]
} }
```

| UI element | Source |
|---|---|
| Hero count | `payments.submitted + payments.received_by_pastor` |
| Students | `students.active` |
| Courses | **gap** – not in the payload yet (see §9, item 2) |
| This month | **gap** – design shows an amount (€8,450); backend only returns a **count** (`approved_this_month`) (§9, item 2) |
| Recent activity | `recent_activity[]`; map `action` to a sentence. **Gap:** needs the student name and the amount in each item (§9, item 3) |

Pull to refresh; refresh when the app returns to the foreground. Bell → notification list (§8).

### 4.3 Payment approvals — `admin-approvals`

**Layout:** title **Payment approvals**, subtitle "Check each screenshot before approving". Segmented tabs: **Pending 6 · Approved · Rejected**
(the count only on Pending). Then a white list; each row: 52 × 64 thumbnail of the screenshot, student name (700), course (13 muted, one line, ellipsis),
"18 Nov, ID TXN48213" (13 muted), amount on the right (Spectral 19 / 700). Row → Approval detail.

**Data:** `GET /payments?status=…&page=1&per_page=20`

| Tab | Query | Notes |
|---|---|---|
| Pending | `status=submitted` **and** `status=received_by_pastor` | The API takes one status; either call twice and merge by date, or use the proposed `status=pending` alias (§9, item 1). Show a small blue "Received by pastor" chip on the row when applicable — admins may see this internal status, **students never do**. |
| Approved | `status=approved` | |
| Rejected | `status=rejected` | |

Row fields from `data[]`: `uuid`, `student.name`, `course.title`, `reference` (the "ID"), `paid_on` (date), `amount` + `currency`, `status`, `route`, `origin`, `proofs[0].uuid` (thumbnail).

- **Thumbnail:** `GET /payments/{uuid}/proofs/{proof_uuid}` → `{ data:{ url, expires_in:300 } }` → load that signed URL. Fetch lazily as rows scroll into view; cache by `proof_uuid`; the URL expires in **5 minutes**, so re-request on 403/expired. PDFs show a document placeholder instead.
- Rows with `origin = "enrollment"` are **Course fee** rows created automatically when a course is assigned: they have no screenshot. Show a document icon and the label "Course fee"; the detail screen has no screenshot panel (Approve / Reject still work).
- Paging: infinite scroll with `page`, `per_page ≤ 50`. Empty state: "Nothing waiting. Nice."
- Filter by route (Country level admin · Direct to pastor · Account) via a funnel icon in the header: `route=country_admin|pastor|account`. (Not in the design; small addition, see §10.)

### 4.4 Approve a payment — `admin-approval-detail`

**Layout:** header with back chevron, student name (H1 Spectral 26), "Student ID ABC-2025-017", status chip on the right (Pending).
Screenshot panel (250 high, `screenshot-bg`, radius 16) showing the image, with a 44 px round **zoom** button bottom-right (opens full-screen pinch-zoom).
Key-value rows: **Course · Amount entered · Payment ID · Date paid · Balance after approval**.
Field **Reason, if you reject** (placeholder "For example: amount does not match").
Bottom: two buttons, **Reject** (red outline) and **Approve** (green).

**Data:** `GET /payments/{uuid}`

| UI | Field |
|---|---|
| Name / ID | `student.name`, `student.student_code` |
| Chip | `student_status` (`pending / approved / rejected`) — or `status` for the internal word |
| Course | `course.title` |
| Amount entered | `amount` + `currency` |
| Payment ID | `reference` |
| Date paid | `paid_on` |
| Balance after approval | **gap** – needs `course.agreed_fee` minus approved so far minus this amount; computed server-side (§9, item 4) |
| Screenshot | `proofs[]` → signed URL as in §4.3 (swipe through if more than one) |
| Also show (small, collapsed) | `route`/`pastor_name`, `method`, `student_note`, `history[]` timeline, `admin_note` |

**Actions**

| Button | Call | Rules |
|---|---|---|
| **Approve** | `PATCH /payments/{uuid}/status` `{ "status": "approved" }` | Confirm sheet: "Approve €150 for Esther Mary?" |
| **Reject** | `PATCH /payments/{uuid}/status` `{ "status": "rejected", "reason": "…" }` | **Reason is required.** If the field is empty, focus it and show "Please say why." The reason is shown to the student. |
| *(extra)* Mark received by pastor | `PATCH …/status` `{ "status": "received_by_pastor", "admin_note": "…" }` | Only when `route = pastor` and status is `submitted`. Student still sees *Pending*. |

After success: toast ("Approved" / "Rejected"), pop back, remove the row from Pending, refresh the home count.
Failures: `422 invalid_status_transition` (someone else changed it) → "This payment was just updated." then reload the detail.
`403` → show "You can't do this." A super admin can also correct an already-decided payment (reason required); admins can't.
Disable both buttons while sending. Use the idempotent nature of the endpoint: a double tap must not send twice.

### 4.5 Manage courses — `admin-courses`

**Layout:** title **Courses**, subtitle "4 programs", blue **+ Add course** button (44 high) top-right. White list, each row:
course name (Spectral 18 / 600), sub-line (13 muted), status chip (**Active** green / **Draft** grey), chevron.

**Data:** `GET /courses` → `data[]` with `uuid, title, status, duration_label, fee_amount, fee_currency, …`.

| UI | Field |
|---|---|
| Chip | `status`: `published` → "Active", `draft` → "Draft", `archived` → "Archived" (grey) |
| Sub-line | design: "58 students, €450 a year". Use `"{students_count} students · {fee_currency} {fee_amount} · {duration_label}"`. **Gap:** `students_count` (§9, item 2). |

- **Add course** → full-screen form: Title, Short description, Description, **Duration** (number + unit: days / weeks / months / years), Fee + currency, Eligibility, Status, Modules (add / reorder rows). `POST /courses`. Validation errors (422) are shown under each field.
- **Row tap** → same form prefilled: `GET /courses/{uuid}` then `PUT /courses/{uuid}`; quick status switch `PATCH /courses/{uuid}/status` `{status}`.
- **Delete** (in the form's overflow menu): `DELETE /courses/{uuid}`. If the course has enrollments the API refuses with 422, so offer **Archive** instead.

### 4.6 Admin profile — `admin-profile`

**Layout:** centred avatar (88 px navy circle with initials, gold ring), name (Spectral 26), role line ("Principal and founder", 14 muted).
Menu list (56 px rows, icon · label · chevron): **Staff and roles**, **College details**, **Bank details shown to students**, **Notifications**,
**Change password**, **Sign out** (red).

| Row | v1 behaviour |
|---|---|
| Name / role | `GET /me` → `name`, `roles[]`. The design's free-text title ("Principal and founder") needs a profile field (§9, item 5); until then show the role label ("Super admin" / "Admin"). |
| Staff and roles | **Hide in v1.** Backend has no staff management endpoints (web admin only, §9, item 6). |
| College details | Contact email, WhatsApp number + message, office hours: `GET /settings/contact`. Editing (`PUT /settings/contact`) is **super admin only**; for `admin` show read-only. |
| Bank details shown to students | **Hide in v1.** The backend no longer has how-to-pay settings (removed on purpose). Re-add only if the product wants it back (§9, item 7). |
| Notifications | Toggle push on/off: registers or deletes the FCM token (§8). |
| Change password | Form: current, new, confirm (eye toggles). `PUT /auth/password` `{current_password, password, password_confirmation}`. Rules: ≥ 8 chars, upper + lower case, a number. Other devices are signed out. |
| Sign out | `POST /auth/logout` → delete the device token → wipe secure storage → Login. Works even if the network call fails. |

---

## 5. API client rules

**Base URL** comes from build config: `API_BASE_URL=https://admin.example.org/api/v1`. HTTPS only; reject plain HTTP in release builds.

**Headers on every request**

```
Accept: application/json
Authorization: Bearer <token>          # not on /auth/login
X-App: admin
X-App-Version: 1.0.0
Content-Type: application/json
```

**Response shapes**

- Lists: `{ "data": [...], "links": {...}, "meta": { "current_page", "per_page", "total", "last_page", ... } }`
- One object: `{ "data": { ... } }`
- Money is a **string** (`"150.00"`) with a separate `currency`: never parse into a float for storage; format for display only.
- Dates are ISO-8601 (`2026-11-18`, or with offset). Show in the device's locale, e.g. "18 Nov".

**Error shape (always)**

```json
{ "message": "…", "code": "validation_error", "errors": { "reason": ["A reason is required."] } }
```

| HTTP | `code` | App behaviour |
|---|---|---|
| 401 | `unauthenticated` | Clear the token, go to Login, toast "Please sign in again." (also happens after 12 h) |
| 403 | `password_change_required` | Go to Change password |
| 403 | `account_inactive` | Sign out with a message |
| 403 | `forbidden` | Inline "You can't do this." |
| 404 | `not_found` | "This item no longer exists." and go back |
| 422 | `validation_error` | Put `errors.<field>` under the matching field |
| 422 | `invalid_status_transition` | Reload the item and say it just changed |
| 429 | `too_many_requests` | "Too many tries." Respect `Retry-After` |
| 5xx / no network | `server_error` | "Couldn't reach the college server. Try again." Keep the last cached screen. |

**Interceptor order:** add headers → send → on 401 clear session & redirect → map error body to a typed `ApiError`.
Timeouts: connect 10 s, receive 30 s. Retry only idempotent GETs, once.

---

## 6. State, caching and offline

- Cache the last **dashboard** and **first page of each approvals tab** in memory + disk so the app opens instantly; show a thin "Updated 2 min ago" label and refresh in the background.
- Never cache screenshots or signed URLs to disk beyond the session (they are financial documents). Memory cache only.
- Approve / Reject need the network. If offline, disable the buttons and say so. Do **not** queue approvals.
- Loading: skeleton rows (same height as real rows). Empty: short sentence + the same typography as the design. Error: inline message with **Try again**.

---

## 7. Security rules for the app

- Token only in Keychain / Keystore. Never log tokens, passwords or full signed URLs.
- Screenshots and money screens: set `FLAG_SECURE` (Android) / hide in app-switcher snapshot (iOS).
- Optional biometric unlock when the app returns after > 5 minutes in the background.
- Auto sign-out on 401 and on logout from another device (password change revokes other tokens).
- Certificate pinning is optional; HTTPS validation must not be disabled.
- The app contains no secrets (no API keys other than Firebase's public config).
- Root / jailbreak warning is optional, not required.

---

## 8. Push notifications

- After login: get the FCM token, then `POST /devices` `{ "fcm_token": "...", "platform": "android|ios" }` with the admin token. On sign-out / notifications-off: `DELETE /devices/{token}`.
- Intended pushes to admins: "New payment from Esther Mary — €150" (tapping opens that approval) and "6 payments are waiting" (optional daily).
- **Backend status:** the device endpoints and push sender exist for **students** only. The admin routes `POST/DELETE /admin/devices` and the "new payment submitted" notification are not built yet (§9, item 8). Until then the bell shows an empty state and the app polls the dashboard every 60 s while open.
- Deep links: `amenadmin://approvals/{payment_uuid}`.

---

## 9. Backend gaps found while reading the design

The design needs a few things the API does not return yet. None change the data model. Do these before (or while) building the app.

| # | Needed by | Gap | Proposed change |
|---|---|---|---|
| 1 | Approvals "Pending" tab | `status` filter accepts one value | Accept `status=pending` ⇒ `submitted` + `received_by_pastor` |
| 2 | Home strip, course list | Dashboard has no `courses` count or **money** total; courses have no student count | Add `courses.published`, `approved_amount_this_month` (string + currency, per currency), and `students_count` on the course resource |
| 3 | Recent activity | Items are `{action, actor, at}` without the student or amount | Return `summary` text or `student_name`, `amount`, `currency`, `course_title` per item |
| 4 | Approval detail | "Balance after approval" | Add to payment detail: `fee_summary: { agreed_fee, approved_total, balance_after_approval }` |
| 5 | Profile | Free-text job title ("Principal and founder") | Add nullable `users.title` and return it from `/me` |
| 6 | Profile | "Staff and roles" | Admin-user CRUD in the admin API (`admins.manage`, super admin only), or keep on the web admin |
| 7 | Profile | "Bank details shown to students" | Removed from the backend on purpose. Decide: drop the row (v1 default) or restore the setting |
| 8 | Bell / push | Admin push + notification list | `POST/DELETE /admin/devices`, `GET /admin/notifications`; notify admins when a payment is submitted |
| 9 | Login | Forgot password | Not available. v1 = "ask the college office", an admin resets it from the web |
| 10 | Approvals | Thumbnail needs a small image | Optional `thumb_url`/preview size endpoint; v1 downloads the full proof once per row |

---

## 10. Not in the design (decide before building)

The canvas has six admin screens only. The backend can do more; these are **candidates for v1.1**, not part of the first build:

1. **Student list + detail** (search by name/code/phone, call / WhatsApp / email, assign a course, edit it, reset password, deactivate). Endpoints already exist: `/students`, `/students/{uuid}`, `/students/{uuid}/enrollments`, `/enrollments/{uuid}`, `/students/{uuid}/reset-password`, `/students/{uuid}/status`, `/search`.
2. **Create student** form (country dial-code picker, date of birth ⇒ first password `DDMMYYYY`, agreed fee). `POST /students` returns the first password once; show it in a one-time sheet with Copy and WhatsApp share.
3. **Payments route filter** and the three routes (Country level admin / Direct to pastor / Account) as chips.
4. **Announcements** create/list (`/announcements`).

---

## 11. Build order

1. Project, theme tokens, fonts, `ApiClient`, secure storage, error mapping.
2. Login + session restore + sign-out + change password.
3. Bottom tab shell with the red ribbon.
4. Approvals list (all three tabs) → detail → approve / reject (this is the core value; ship it first).
5. Home dashboard (+ pull to refresh).
6. Courses list + form.
7. Profile + college details (read-only for `admin`).
8. Push registration and deep links (after the backend items in §9.8).
9. Hardening: `FLAG_SECURE`, 401 handling, accessibility pass, release config.

---

## 12. Test checklist

**Auth** · wrong password shows the generic message · inactive account blocked · 12-hour expiry sends you to Login · forced password change blocks all other screens · a **student** account cannot sign in.

**Approvals** · Pending shows both `submitted` and `received_by_pastor` · Reject without a reason is blocked on the client **and** shows the server 422 if bypassed · Approve moves the row to Approved and lowers the home count · a payment changed by someone else shows the "just updated" message · expired signed URL reloads the image · course-fee rows show no screenshot · double-tap on Approve sends one request.

**Courses** · duration unit and number are both required · cannot delete a course with enrollments (offers Archive) · status chip matches `published/draft/archived`.

**Roles** · `admin` sees College details read-only; `super_admin` can edit · hidden menu rows (Staff and roles, Bank details) are not reachable.

**Quality** · text contrast ≥ 4.5:1 · every icon-only button has a label ("Notifications", "Show password", "Zoom screenshot", "Back") · touch targets ≥ 44 · works at 360 px width and with 130 % font size · screenshots are blocked from the app switcher.

---

## 13. Environment

```
API_BASE_URL=https://admin.example.org/api/v1
APP_NAME=Amen Bible College Admin
FIREBASE_*=        # google-services.json / GoogleService-Info.plist
SENTRY_DSN=        # optional crash reporting (no personal data in breadcrumbs)
```

Local development against this repo: `php artisan serve` → `http://10.0.2.2:8000/api/v1` from the Android emulator, `http://127.0.0.1:8000/api/v1` on the iOS simulator.
Seeded login: `admin@example.org` / `Admin@123` (change it before any real use).
