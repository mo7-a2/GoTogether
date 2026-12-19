# GoTogether — Phase A: Planning & Architecture

**Project:** GoTogether — Ride Booking & Local Mobility Platform
**Module:** SW302 Web Engineering — individual practical project
**Status:** Phase A deliverable, submitted for approval. **No application code has been written.**
**Target environment:** Windows 10/11 + XAMPP (Apache 2.4, PHP 8.2, MySQL/MariaDB, phpMyAdmin) + VS Code
**Document version:** 1.0 · 2026-12-13

---

## 0. Scope of this document

This is a planning document only. It contains exactly the Phase A deliverables:

1. System requirements
2. Functional requirements
3. Non-functional requirements
4. User role permissions matrix
5. Database design (table explanations + ERD in Mermaid syntax)
6. MVC architecture
7. Complete folder structure
8. Page and route list
9. Implementation plan (Phase B breakdown)
10. Assumptions, ambiguities resolved, and out-of-scope items

No PHP, SQL, HTML/CSS/JS, README, or seed data is produced until you approve.

---

## 1. System Requirements

### 1.1 Software requirements

| Component | Minimum | Target / Notes |
|---|---|---|
| XAMPP | 8.1.x | **8.2.x** (ships PHP 8.2, Apache 2.4, MySQL/MariaDB, phpMyAdmin, FileZilla) |
| PHP | 8.1 | 8.2.x — native PHP, custom MVC, no Composer packages |
| Web server | Apache 2.4 (XAMPP) | `.htaccess` + `mod_rewrite` enabled (default in XAMPP) |
| Database | MySQL 5.7 / MariaDB 10.4 | MySQL/MariaDB via XAMPP with **InnoDB** (transaction + foreign-key support) |
| DB admin tool | phpMyAdmin (bundled) | Import `schema.sql` / `seed.sql` |
| Editor | — | Visual Studio Code |
| Browser | Chrome / Edge / Firefox (recent) | `fetch` API, CSS grid/flex, ES6 |
| OS | Windows 10/11 | Also runs on macOS/Linux XAMPP builds |

**Required PHP extensions:** `pdo_mysql` (core DB access), `fileinfo` (upload MIME verification), `mbstring` (string-safe validation), `json`, `session`, `openssl` (random tokens). All are enabled by default in XAMPP; the README will include a check page.

`gd` / `imagick` are **not** required (we validate images, we do not resize them server-side; CSS handles presentation).

### 1.2 Hardware requirements

Any machine that runs XAMPP: ~4 GB RAM, ~500 MB free disk, one free port pair (Apache 80, MySQL 3306). No GPU, no external service.

### 1.3 Network requirements

**None at runtime.** Decisions that guarantee this:

- Bootstrap 5 CSS/JS is shipped **locally** in `public/assets/vendor/bootstrap/` (no CDN dependency; works offline during the exam).
- No paid or free third-party APIs: no maps API, no GPS service, no payment gateway, no SMS/email provider.
- Everything that would normally be an external service (distance, driver location, payment, ETA) is **simulated in MySQL/PHP and labeled as simulated in the UI**.

### 1.4 Deployment layout on XAMPP (important architectural decision)

The brief requires application source **outside the public web root**. Two supported layouts will be documented:

1. **Recommended — virtual host** (cleanest):
   `gotogether.local` → `DocumentRoot "C:/xampp/htdocs/gotogether/public"`
   with a `<Directory>` block and `hosts` file entry. README will give the exact `httpd-vhosts.conf` snippet and hosts-file line.
2. **Fallback — no Apache config editing** (fits the standard XAMPP workflow):
   project placed at `C:/xampp/htdocs/gotogether`, with a **root `.htaccess` shim** that rewrites every request into `public/` and blocks direct access to `app/`, `config/`, `database/`, `routes/`, `storage/`, `tests/`. Result: `http://localhost/gotogether/` works while source stays outside the served folder.

Both layouts are delivered; neither exposes `config/database.php` or `storage/`. Uploaded files are served only from `public/uploads/`, which carries its own `.htaccess` disabling PHP execution (plus MIME whitelist on upload).

### 1.5 Runtime configuration

- Timezone: `Africa/Cairo` (config value, displayed on timestamps).
- Currency: **EGP** (configurable in `fare_settings`).
- No composer, no node, no build step. Plain files, deployable by copy.

---

## 2. Functional Requirements

Legend: each requirement is planned to be implemented and individually testable. IDs are referenced by the route list, implementation plan, and test checklist.

### 2.1 Authentication (AUTH)

| ID | Requirement |
|---|---|
| AUTH-01 | A visitor can self-register as a **passenger** (full name, email, phone, password, password confirmation). |
| AUTH-02 | All auth inputs are validated server-side (required, email format, E.164-ish phone, min password length 8, confirmation match) with field-level error messages. |
| AUTH-03 | Duplicate email is rejected case-insensitively (DB unique + app check) with a friendly message; duplicate phone likewise. |
| AUTH-04 | Passwords are hashed with `password_hash()` (bcrypt/ARGON2ID where available); plaintext is never stored, logged, or displayed. |
| AUTH-05 | Login verifies with `password_verify()`, regenerates the session ID, and stores only user-id + role in the session. |
| AUTH-06 | Failed logins return a generic "Invalid email or password" (no account enumeration) and are throttled (5 attempts / 10 min per email+session). |
| AUTH-07 | Logout is POST-only, CSRF-protected, destroys the session and rotates the CSRF token. |
| AUTH-08 | Suspended accounts cannot log in and receive a clear message. |
| AUTH-09 | Unauthenticated access to a protected page redirects to login and returns the user to the originally requested URL after login. |

### 2.2 Authorization & roles (RBAC)

| ID | Requirement |
|---|---|
| RBAC-01 | Four roles: **passenger, driver, operations, admin**. Each has its own dashboard at a distinct route prefix. |
| RBAC-02 | Every non-public route passes through Auth + Role middleware **server-side**; hidden buttons are never the only protection. |
| RBAC-03 | Unauthorized access returns HTTP 403 with a friendly page (JSON 403 for API endpoints), and the attempt is logged. |
| RBAC-04 | Ownership checks: a passenger can act only on their own rides; a driver only on the ride assigned to them; a driver only on their own vehicle. Admin overrides are explicit. |
| RBAC-05 | Identity and role always come from the session — never from submitted form fields, hidden inputs, or query strings. |

### 2.3 Ride booking (BOOK)

| ID | Requirement |
|---|---|
| BOOK-01 | Passenger enters pickup and destination, either as free text or by selecting a known landmark (landmark selection enables a simulated distance estimate). |
| BOOK-02 | Passenger selects an **active** payment method (admin-configured). Inactive/missing methods are rejected server-side. |
| BOOK-03 | Live fare + ETA estimate is shown before submission via AJAX (debounced on landmark change). |
| BOOK-04 | Ride request is submitted via AJAX; the response returns the new ride id, status `pending`, and fare breakdown. |
| BOOK-05 | Validation: both locations present, pickup ≠ destination, active payment method, no other open ride from the same passenger (max one active ride per passenger). |
| BOOK-06 | Passenger can cancel eligible rides (`pending`, `accepted`, `driver_arriving`) with a reason; `in_progress` cannot be cancelled by the passenger. History is preserved (status cancelled — never deleted). |
| BOOK-07 | Ride history page with pagination and status filter (own rides only). |

### 2.4 Driver matching (MATCH)

| ID | Requirement |
|---|---|
| MATCH-01 | Available drivers = approved + availability `available`; listed via AJAX endpoint for the matching screen and used by the matcher. |
| MATCH-02 | Matching model (documented and simple): a `pending` ride enters a **broadcast queue** visible to all eligible drivers; the first driver to accept wins. Ranking shown to drivers is deterministic (rating, then fewest active rides). This is a deliberate simplification of dispatch — explained in README. |
| MATCH-03 | Accept is **atomic**: inside a DB transaction the ride row is locked (`FOR UPDATE`), re-validated as `pending`, the driver re-validated as available with no active ride; only then are ride.driver_id, status `accepted`, driver availability `on_trip`, and history rows written and committed. Two drivers can never be assigned; one driver can never hold two active rides. |
| MATCH-04 | Reject/decline hides the ride from that driver's queue (recorded in `ride_declines`) and returns them a success response; the ride stays `pending` for others. |
| MATCH-05 | No-driver case: the passenger tracking view shows "no driver available yet" and, if the ride stays pending, offers alternative transport options (Module 9) — no cash-based fake assignment. |

### 2.5 Trip management (TRIP)

| ID | Requirement |
|---|---|
| TRIP-01 | Status workflow: `pending → accepted → driver_arriving → in_progress → completed`, plus `cancelled` from allowed earlier states. Transitions validated against an explicit transition map (server-side; invalid transitions return 409). |
| TRIP-02 | Only the assigned driver advances status forward; the passenger can only view. |
| TRIP-03 | Every transition writes a `ride_status_history` row (from, to, actor, note, timestamp) rendered as a timeline. |
| TRIP-04 | Completing a ride: settles the simulated payment, releases the driver (`on_trip → available`), timestamps `completed_at`, and unlocks ratings. |
| TRIP-05 | Cancellation records who and why, releases the driver, and cancels/refunds the payment record as appropriate. |
| TRIP-06 | Both parties see a ride detail page with role-appropriate actions only. |

### 2.6 Trip tracking (TRACK) — simulated

| ID | Requirement |
|---|---|
| TRACK-01 | Tracking page shows pickup, destination, status timeline, assigned driver + vehicle, ETA, and a progress bar derived from status stage. |
| TRACK-02 | AJAX polling (~10 s) refreshes status/ETA/history without reloading; polling stops on terminal status. |
| TRACK-03 | A persistent badge states: **"Simulated tracking — no live GPS."** No feature claims real-time location. |
| TRACK-04 | ETA = remaining simulated distance ÷ configured average speed + pickup buffer, where "remaining" comes from a stage-based fraction of the estimated distance (documented in code comments and README). |

### 2.7 Fare estimation (FARE)

| ID | Requirement |
|---|---|
| FARE-01 | Formula: `total = max(min_fare, base_fare + distance × price_per_km + duration × price_per_minute + booking_fee + service_fee_percent% of subtotal)`. Components stored separately. |
| FARE-02 | Admins edit fare settings; saving creates a **new active settings row** and deactivates the previous one (history preserved; exactly one active row enforced in a transaction). |
| FARE-03 | Each ride stores a **fare snapshot** (settings id + base/distance/fees/total) so later price changes never rewrite past rides. |
| FARE-04 | The UI labels all pre-trip amounts as **estimates**, shows the full breakdown, and states that final amount = recorded snapshot with no hidden fees. |

### 2.8 Payment simulation (PAY)

| ID | Requirement |
|---|---|
| PAY-01 | Payment methods are admin-configured rows (`Cash`, `Simulated Card`, plus any admin-added method), only active ones selectable. |
| PAY-02 | On booking, a `payments` row is created with status `pending`, amount = fare snapshot, and a generated reference like `SIM-2026-000123`. |
| PAY-03 | On completion: cash → recorded as paid at completion; simulated card → automatically marked `simulated_paid`. Both are labeled "SIMULATED" everywhere. |
| PAY-04 | **No card numbers, CVV, expiry, or any payment credential is requested or stored** — simulated card requires no fields. Payment history page shows status per ride. |
| PAY-05 | Cancellation before completion marks the payment `cancelled`; if already paid, `refunded` (admin action or automatic per documented rule). |

### 2.9 Ratings & reviews (RATE)

| ID | Requirement |
|---|---|
| RATE-01 | After `completed`, the passenger rates the driver 1–5 stars + optional comment. |
| RATE-02 | After `completed`, the driver rates the passenger the same way. |
| RATE-03 | Duplicate rating per (ride, rater) blocked by a DB unique constraint **and** an app check; duplicate attempts return a clear error. |
| RATE-04 | Average rating + count cached on `drivers` (recomputed on insert); passenger average computed on demand for drivers' view of their trips. |
| RATE-05 | Ratings restricted to ride participants and to completed rides. |

### 2.10 Complaints (COMP)

| ID | Requirement |
|---|---|
| COMP-01 | Passenger or driver submits a complaint: category, subject, description, optional related completed/cancelled ride. |
| COMP-02 | Complainant sees their own complaints with status and resolution notes. |
| COMP-03 | Operations/Admin see a filterable queue (status, priority, date) and a full detail view. |
| COMP-04 | Status flow: `open → under_review → resolved | rejected → closed`. Resolving/rejecting requires resolution notes; every change is stamped with handler and time. |
| COMP-05 | Complaint detail loads via AJAX into a panel/modal; status update is AJAX with in-page confirmation and toast — no full reload. |
| COMP-06 | Complaints are never hard-deleted; full resolution history is retained. |

### 2.11 Alternative transportation (ALT)

| ID | Requirement |
|---|---|
| ALT-01 | Admin CRUD for alternative transport: type (bus, metro, microbus, shared van, other), provider, start, end, route description, estimated duration, estimated cost, operating hours, notes, active flag. |
| ALT-02 | Public page lists active options with search/filter by start/end; every entry carries a **"Sample data — not live"** badge and `data_source = sample|manual` is shown. |
| ALT-03 | Alternative options are surfaced inside the passenger ride flow (e.g., when no driver has accepted after a threshold, or via a "Compare with alternatives" link). |

### 2.12 Administration (ADMIN)

| ID | Requirement |
|---|---|
| ADMIN-01 | Users: list/search/filter, create staff accounts, edit profile & role (restricted role set), deactivate (soft) — **no hard delete of users with ride history**. |
| ADMIN-02 | Drivers: approve pending driver applications, suspend/reactivate; view license info and rating. |
| ADMIN-03 | Vehicles: list, filter by driver/status, edit, deactivate, view image. |
| ADMIN-04 | Rides: monitor all rides with filters, view detail incl. history and payment; force-cancel with mandatory reason (soft, history preserved). |
| ADMIN-05 | Fare settings: view active + past, edit (new version row). |
| ADMIN-06 | Payment methods: CRUD + activate/deactivate with sort order. |
| ADMIN-07 | Alternative transport: full CRUD with activation toggle. |
| ADMIN-08 | Complaints: full oversight + status changes + resolution notes. |
| ADMIN-09 | Ratings: read-only overview with filters (driver, rating value). |
| ADMIN-10 | Dashboard statistics: ride counts by status, completion rate, simulated revenue, new users, top-rated drivers — refreshed via AJAX. |
| ADMIN-11 | Reports: rides per day (last 14 days), revenue by payment method, driver performance, with **CSV export** (streamed, no external library). |
| ADMIN-12 | Audit log (optional but planned): key admin actions (role change, fare change, cancellation) recorded in `audit_logs` and viewable. |

### 2.13 File upload (UPLOAD)

| ID | Requirement |
|---|---|
| UPLOAD-01 | Driver profile photo: JPG/PNG/WebP, ≤ 2 MB, validated by extension allow-list + `finfo` real MIME + `getimagesize()`; stored under `public/uploads/avatars/` with a random unique filename and a non-executable extension. |
| UPLOAD-02 | Vehicle image: same pipeline into `public/uploads/vehicles/`. |
| UPLOAD-03 | Replacing an image safely unlinks the previous file only after the new one is stored; path traversal is impossible (server-generated names only). |
| UPLOAD-04 | Images are displayed in driver profile, vehicle card, passenger ride view, and admin lists; a placeholder is shown when absent. |
| UPLOAD-05 | Only the owning driver (or admin) may upload; identity from session; failures return field-level errors (JSON for AJAX uploads) with no partial DB writes. |

### 2.14 AJAX interactions (AJAX)

| ID | Requirement | Endpoint |
|---|---|---|
| AJAX-01 | Retrieve available drivers with loading state, empty state, and error toast | `GET /api/drivers/available` |
| AJAX-02 | Submit ride request asynchronously and render fare breakdown + ride id | `POST /api/rides` |
| AJAX-03 | Update ride status without page refresh (driver) and live poll for tracking | `POST /api/driver/rides/{id}/status`, `GET /api/rides/{id}/track` |
| AJAX-04 | Toggle driver availability asynchronously with optimistic UI + rollback on failure | `POST /api/driver/availability` |
| AJAX-05 | Retrieve updated dashboard statistics (admin & operations) without reload | `GET /api/admin/stats`, `GET /api/operations/stats` |
| AJAX-06 | Load and update complaint information asynchronously | `GET /api/complaints/{id}`, `POST /api/complaints/{id}/status` |
| AJAX-07 | Extra: live fare/ETA estimate, accept/reject requests, driver pending-queue refresh | `POST /api/fare/estimate`, `POST /api/driver/rides/{id}/accept`, `.../reject`, `GET /api/driver/requests` |

All endpoints return real server-generated JSON, validate on the server, use the standard envelope (§6.5), and require the CSRF token header on state-changing calls.

### 2.15 Reports (RPT)

| ID | Requirement |
|---|---|
| RPT-01 | Admin dashboard: rides by status, total/completed/cancelled, completion %, simulated revenue, active drivers, pending complaints. |
| RPT-02 | Operations dashboard: live counts of pending/active rides, unassigned queue size, open complaints, available drivers. |
| RPT-03 | Report page + CSV export built from SQL aggregates (no fake numbers). |

---

## 3. Non-Functional Requirements

| ID | Category | Requirement | How it is verified |
|---|---|---|---|
| NFR-01 | Security | **All** SQL uses PDO prepared statements with bound parameters; zero string-interpolated queries. | Code review + test with malicious input (`' OR 1=1 --`) |
| NFR-02 | Security | Output escaping through a single helper (`e()`) in all views; raw echo of user data forbidden. | Stored-XSS test: complaint text `<script>alert(1)</script>` renders inert |
| NFR-03 | Security | CSRF token on every state-changing request (form hidden field or `X-CSRF-Token` header), verified server-side; token rotation on login/logout. | Replay POST without token → 419/403 |
| NFR-04 | Security | Session hardening: `httponly`, `samesite=Lax`, `use_strict_mode`, ID regeneration on privilege change. | Inspect cookie flags; login → new PHPSESSID |
| NFR-05 | Security | Uploads: extension + real MIME + image-dimension checks, random names, size cap, `public/uploads/.htaccess` disables script execution. | Upload PHP file disguised as .jpg → rejected; request `.php` in uploads → 403 |
| NFR-06 | Security | Authorization enforced server-side per route AND per record ownership; frontend hiding alone never relied upon. | Curl direct API calls with wrong role → 403 |
| NFR-07 | Security | Credentials in `config/database.php` only (git-ignored; `database.example.php` provided); no credentials in views/JS/logs. `.gitignore` excludes config + uploads. | grep repository for password strings |
| NFR-08 | Reliability | Driver accept + fare versioning run inside transactions with row locks; race test with two parallel accepts yields exactly one winner. | Concurrent curl script in `tests/` |
| NFR-09 | Error handling | Exceptions → `storage/logs/app.log` + generic 500 page/JSON; `display_errors=Off`; PDO error mode = exception; no stack traces to users. | Trigger DB failure; response shows friendly message only |
| NFR-10 | Usability | Mobile-first Bootstrap 5, usable at 360 px, 768 px, 1440 px; consistent status badges, empty states, loading spinners, toasts; visible labels (no placeholder-only fields). | Manual viewport checks + checklist |
| NFR-11 | Accessibility | Semantic headings, labels tied to inputs, ≥ 4.5:1 contrast for body text, keyboard-operable primary flows, `aria-live` for AJAX feedback. | Keyboard-only booking test |
| NFR-12 | Performance | Every FK indexed; paginated lists (10–20 rows); dashboard stats via aggregate SQL; target < 300 ms per typical page on local XAMPP. | Query review + timing in test log |
| NFR-13 | Maintainability | PSR-12-style naming, one class per file, no business logic in views, no SQL in controllers (models/services only), documented services. | Structure walkthrough during exam |
| NFR-14 | Integrity | FK constraints (InnoDB), unique constraints for email/rating/etc., money as `DECIMAL` (never float), status values constrained at DB + app layer. | Deliberate invalid insert rejected by DB |
| NFR-15 | Transparency | Simulated features (distance, ETA, tracking, payments, alternative transport data) labeled in UI and README; no false claims. | UI review during demo |
| NFR-16 | Portability | Runs on stock XAMPP without editing PHP config; both deployment layouts (§1.4) documented; no absolute paths in code. | Clean-install test on Windows |
| NFR-17 | Testability | Automated smoke tests executable via PHP CLI against the local DB; every functional requirement has a manual checklist row with expected result. | Test report file (executed results only) |

---

## 4. Role Permissions Matrix

Legend: ✅ allowed · ❌ forbidden · **Own** = only records owned by the logged-in user · **Assigned** = only the ride assigned to that driver.

| Capability | Guest | Passenger | Driver | Operations | Admin |
|---|:--:|:--:|:--:|:--:|:--:|
| View landing / public pages | ✅ | ✅ | ✅ | ✅ | ✅ |
| Browse alternative transport (public) | ✅ | ✅ | ✅ | ✅ | ✅ |
| Public fare estimator (no booking) | ✅ | ✅ | ✅ | ✅ | ✅ |
| Register / log in | ✅ | — | — | — | — |
| Log out | — | ✅ | ✅ | ✅ | ✅ |
| Passenger dashboard | ❌ | ✅ | ❌ | ❌ | ❌ |
| Book a ride | ❌ | ✅ | ❌ | ❌ | ❌ |
| View / cancel own rides | ❌ | Own | ❌ | ❌ | ✅ (force-cancel w/ reason) |
| Submit complaint | ❌ | ✅ | ✅ | ❌ | ❌ |
| View own complaints | ❌ | Own | Own | ✅ all | ✅ all |
| Rate counterpart after trip | ❌ | Own rides | Own rides | ❌ | ❌ |
| View ratings | ❌ | Received (aggregate) | Received + list | ✅ all | ✅ all |
| Driver dashboard | ❌ | ❌ | ✅ | ❌ | ❌ |
| Toggle own availability | ❌ | ❌ | ✅ | ❌ | ❌ |
| View pending request queue | ❌ | ❌ | ✅ | ✅ read-only | ✅ read-only |
| Accept / reject ride | ❌ | ❌ | ✅ | ❌ | ❌ |
| Advance trip status | ❌ | ❌ | Assigned | ❌ | ❌ |
| Manage own vehicle + image | ❌ | ❌ | ✅ | ❌ | ✅ (edit/approve) |
| Upload own profile photo | ❌ | ❌ | ✅ | ❌ | —— |
| Operations dashboard | ❌ | ❌ | ❌ | ✅ | ❌ |
| Monitor all rides | ❌ | ❌ | ❌ | ✅ | ✅ |
| Review / update complaints (status, notes) | ❌ | ❌ | ❌ | ✅ | ✅ |
| View drivers overview / availability | ❌ | ❌ | ❌ | ✅ | ✅ |
| Admin dashboard + statistics | ❌ | ❌ | ❌ | ❌ | ✅ |
| Manage users (create staff, edit, deactivate) | ❌ | ❌ | ❌ | ❌ | ✅ |
| Approve / suspend drivers | ❌ | ❌ | ❌ | ❌ | ✅ |
| Manage vehicles (all) | ❌ | ❌ | ❌ | ❌ | ✅ |
| Fare settings | ❌ | ❌ | ❌ | ❌ | ✅ |
| Payment methods | ❌ | ❌ | ❌ | ❌ | ✅ |
| Alternative transport CRUD | ❌ | ❌ | ❌ | ❌ | ✅ |
| Reports + CSV export | ❌ | ❌ | ❌ | ✅ operations summary | ✅ |
| Audit log | ❌ | ❌ | ❌ | ❌ | ✅ |

Server-side enforcement points: route middleware (role), controller ownership checks (record belongs to session user), and model-level guards (e.g., status transition map). Hiding a button is never the control.

---

## 5. Database Design

### 5.1 Conventions

- Engine **InnoDB**, charset `utf8mb4` / collation `utf8mb4_unicode_ci` (case-insensitive email uniqueness).
- Naming: `snake_case`, singular table names, `*_id` primary keys, `*_at` timestamps.
- Money: `DECIMAL(10,2)`; percentages: `DECIMAL(5,2)`; coordinates: `DECIMAL(9,6)`. No floats for money.
- Status columns use `ENUM` values **also** validated in PHP (defense in depth), plus a central transition map.
- Every table has `created_at`; mutable tables have `updated_at`.
- **Historical preservation:** rides, payments, ratings, complaints, and status history are never hard-deleted. "Deletion" UI on referenced entities performs deactivation/cancellation (soft delete); hard delete is permitted only for unreferenced admin-managed rows (e.g., an unused alternative transport entry) and is confirmed in the UI.
- Indexes: every FK indexed; composite indexes for the actual query patterns (listed per table).

### 5.2 Table explanations

#### 5.2.1 `users`
Single identity table for all four roles.

- **PK:** `user_id`
- **Key columns:** `full_name`, `email` (UNIQUE, stored lowercased), `phone` (UNIQUE), `password_hash`, `role` (`passenger|driver|operations|admin`), `account_status` (`active|suspended`), `last_login_at`, timestamps.
- **FKs:** none.
- **Relationships:** 1 user (role=driver) → 0..1 `drivers` row; 1 user → many `rides` (as passenger); 1 user → many `ratings` (rater/ratee); 1 user → many `complaints` (as complainant or handler); 1 user → many `fare_settings` / `alternative_transport` rows (as creator).
- **Constraints/indexes:** UNIQUE(`email`), UNIQUE(`phone`), INDEX(`role`), INDEX(`account_status`).
- **Notes:** no hard delete is offered for users with history — only suspension.

#### 5.2.2 `drivers`
Driver-specific profile, 1:1 with a `users` row whose role is `driver`.

- **PK:** `driver_id`
- **Key columns:** `user_id`, `license_number` (UNIQUE), `approval_status` (`pending|approved|suspended`), `availability` (`offline|available|on_trip`), `photo_path` (nullable), `rating_avg` `DECIMAL(3,2)`, `rating_count`, `total_trips`, timestamps.
- **FKs:** `user_id → users.user_id` — **UNIQUE** (enforces 1:1).
- **Relationships:** 1 driver → many `vehicles`; 1 driver → many `rides`; 1 driver → many `ride_declines`.
- **Constraints/indexes:** UNIQUE(`user_id`), UNIQUE(`license_number`), INDEX(`availability`, `approval_status`) — the driver-matching query uses exactly this composite index.
- **Notes:** `availability` is the single source of truth for matching; `on_trip` is set/cleared inside the same transaction as ride accept/complete/cancel.

#### 5.2.3 `vehicles`
A driver may register one or more vehicles; one is referenced by each ride.

- **PK:** `vehicle_id`
- **Key columns:** `driver_id`, `make`, `model`, `year`, `color`, `plate_number` (UNIQUE), `capacity`, `category` (`economy|comfort|van`), `image_path` (nullable), `status` (`active|inactive`), timestamps.
- **FKs:** `driver_id → drivers.driver_id`.
- **Relationships:** many vehicles → 1 driver; 1 vehicle → many `rides` (historical reference retained even if the vehicle is later deactivated).
- **Constraints/indexes:** UNIQUE(`plate_number`), INDEX(`driver_id`), INDEX(`status`).
- **Notes:** used by the UPLOAD requirement (vehicle image) and shown to passengers on the ride page.

#### 5.2.4 `payment_methods`
Admin-configured list of selectable payment methods.

- **PK:** `method_id`
- **Key columns:** `code` (UNIQUE, e.g., `cash`, `sim_card`), `name`, `description`, `is_active`, `sort_order`, timestamps.
- **FKs:** none.
- **Relationships:** 1 method → many `rides`, `payments`.
- **Constraints/indexes:** UNIQUE(`code`), INDEX(`is_active`, `sort_order`).
- **Notes:** seeded with Cash + Simulated Card; admins can add more (e.g., "Wallet (simulated)"). Deactivated methods disappear from booking options but remain on historical rides.

#### 5.2.5 `fare_settings`
Versioned pricing configuration — exactly one active row at any time.

- **PK:** `fare_setting_id`
- **Key columns:** `currency` (`EGP`), `base_fare`, `price_per_km`, `price_per_minute`, `booking_fee`, `service_fee_percent`, `cancellation_fee`, `min_fare`, `avg_speed_kmh`, `pickup_buffer_minutes`, `is_active`, `effective_from`, `updated_by`, timestamps.
- **FKs:** `updated_by → users.user_id`.
- **Relationships:** 1 active row → many `rides` (each ride snapshots one settings row).
- **Constraints/indexes:** INDEX(`is_active`).
- **Notes:** "new version" model — update = insert new row + deactivate old, inside a transaction. Old rows remain for auditing and are referenced by historical rides.

#### 5.2.6 `landmarks`
Predefined places with coordinates enabling the **simulated** distance estimate.

- **PK:** `landmark_id`
- **Key columns:** `name`, `area`, `latitude`, `longitude`, `is_active`.
- **FKs:** none.
- **Relationships:** 1 landmark → many `rides` (as pickup or destination reference).
- **Constraints/indexes:** INDEX(`area`), INDEX(`is_active`).
- **Notes:** seeded with Ismailia-area locations (university gate, stadium, railway station, etc.). If both endpoints have coordinates: `distance = haversine × 1.30` (documented road factor); otherwise the fare calculator falls back to a configurable default distance and the UI says "distance estimated".

#### 5.2.7 `rides`
Core transactional table.

- **PK:** `ride_id`
- **Key columns:** `passenger_id`, `driver_id` (nullable until accepted), `vehicle_id` (nullable), `pickup_location` + `pickup_landmark_id` (nullable), `destination_location` + `destination_landmark_id` (nullable), `estimated_distance_km`, `estimated_duration_min`, `fare_setting_id`, `base_fare_snapshot`, `distance_fare_snapshot`, `fees_snapshot`, `total_fare`, `payment_method_id`, `status` (`pending|accepted|driver_arriving|in_progress|completed|cancelled`), `cancellation_reason`, `cancelled_by`, `requested_at`, `accepted_at`, `started_at`, `completed_at`, `cancelled_at`, timestamps.
- **FKs:** `passenger_id → users.user_id`; `driver_id → drivers.driver_id`; `vehicle_id → vehicles.vehicle_id`; `fare_setting_id → fare_settings.fare_setting_id`; `payment_method_id → payment_methods.method_id`; `pickup_landmark_id`/`destination_landmark_id → landmarks`; `cancelled_by → users.user_id`.
- **Relationships:** 1 ride → many `ride_status_history`, `ride_declines`, `ratings` (max 2), `complaints` (0..n); 1 ride → 1 `payments`.
- **Constraints/indexes:** INDEX(`passenger_id`, `status`), INDEX(`driver_id`, `status`), INDEX(`status`, `requested_at`) → pending queue and monitoring; INDEX(`requested_at`) → reports.
- **Notes:** the "one active ride per driver" rule is enforced in application transaction logic (checked under row lock), with this composite index supporting the check. No UIS-level constraint can express "at most one row with status in (...)" portably in MySQL 5.7, which is why it is transactional code — documented in the code and in the exam explanation.

#### 5.2.8 `ride_status_history`
Append-only audit trail of the status workflow.

- **PK:** `history_id`
- **Key columns:** `ride_id`, `from_status` (nullable for the initial row), `to_status`, `changed_by` (nullable = system), `note`, `created_at`.
- **FKs:** `ride_id → rides.ride_id`; `changed_by → users.user_id`.
- **Relationships:** many → 1 ride; many → 1 user.
- **Constraints/indexes:** INDEX(`ride_id`, `created_at`).
- **Notes:** powers the tracking timeline; never updated or deleted.

#### 5.2.9 `ride_declines`
Records a driver rejecting a pending ride so it disappears from **that** driver's queue while remaining available to others.

- **PK:** `decline_id`
- **Key columns:** `ride_id`, `driver_id`, `reason` (nullable), `created_at`.
- **FKs:** `ride_id → rides`; `driver_id → drivers`.
- **Constraints/indexes:** UNIQUE(`ride_id`, `driver_id`); INDEX(`driver_id`).
- **Notes:** justified extra table — without it, "reject" could not be implemented without lying to the UI.

#### 5.2.10 `payments`
One payment record per ride (simulated).

- **PK:** `payment_id`
- **Key columns:** `ride_id` (UNIQUE), `payment_method_id`, `amount`, `currency`, `status` (`pending|simulated_paid|failed|refunded|cancelled`), `transaction_reference` (generated, e.g., `SIM-20261213-000042`), `is_simulated` (always 1), `paid_at`, `notes`, timestamps.
- **FKs:** `ride_id → rides.ride_id` (UNIQUE); `payment_method_id → payment_methods.method_id`.
- **Relationships:** 1 ride ↔ 1 payment; many payments → 1 method.
- **Constraints/indexes:** UNIQUE(`ride_id`), INDEX(`status`).
- **Notes:** **explicitly contains no card data fields.** README and UI state the simulation.

#### 5.2.11 `ratings`
Bidirectional ratings, one per direction per ride.

- **PK:** `rating_id`
- **Key columns:** `ride_id`, `rater_id`, `ratee_id`, `rater_role` (`passenger|driver`), `stars` (1–5), `comment` (nullable), `created_at`.
- **FKs:** `ride_id → rides`; `rater_id → users`; `ratee_id → users`.
- **Constraints/indexes:** **UNIQUE(`ride_id`, `rater_role`)** (prevents duplicates per direction at DB level), INDEX(`ratee_id`), INDEX(`stars`).
- **Notes:** app additionally verifies the rater is a participant of that completed ride; driver aggregates are cached on `drivers.rating_avg/rating_count`.

#### 5.2.12 `complaints`
Support/complaint tickets.

- **PK:** `complaint_id`
- **Key columns:** `complainant_id`, `against_user_id` (nullable), `ride_id` (nullable), `category`, `subject`, `description`, `priority` (`low|normal|high`), `status` (`open|under_review|resolved|rejected|closed`), `resolution_notes` (nullable), `handled_by` (nullable), `resolved_at`, timestamps.
- **FKs:** `complainant_id`, `against_user_id`, `handled_by → users.user_id`; `ride_id → rides.ride_id`.
- **Relationships:** many → 1 complainant/handler/ride.
- **Constraints/indexes:** INDEX(`status`, `created_at`), INDEX(`complainant_id`), INDEX(`priority`).
- **Notes:** deletion not exposed anywhere; status + notes carry the lifecycle.

#### 5.2.13 `alternative_transport`
Admin-managed multi-modal options (project identity feature).

- **PK:** `alt_id`
- **Key columns:** `type` (`bus|metro|microbus|shared_van|other`), `provider_name`, `start_location`, `end_location`, `route_description`, `estimated_duration_min`, `estimated_cost`, `currency`, `frequency_note`, `operating_hours`, `notes`, `data_source` (`sample|manual`), `is_active`, `created_by`, timestamps.
- **FKs:** `created_by → users.user_id`.
- **Relationships:** many → 1 admin creator.
- **Constraints/indexes:** INDEX(`type`), INDEX(`is_active`), INDEX(`start_location`, `end_location`).
- **Notes:** seeded rows are marked `sample`; every public entry displays "Sample data — not live".

#### 5.2.14 `audit_logs` *(optional — implemented only if schedule allows; clearly flagged in docs)*
- **PK:** `log_id`; **Columns:** `user_id` (nullable), `action`, `entity_type`, `entity_id`, `meta` (JSON text), `ip_address`, `created_at`.
- **FKs:** `user_id → users`.
- **Constraints/indexes:** INDEX(`user_id`, `created_at`), INDEX(`entity_type`, `entity_id`).
- **Justification:** supports ADMIN-12 (who changed a fare or cancelled a ride); low cost, high demo value. If omitted, no dependent feature claims it.

### 5.3 Relationship summary

- `users` 1 — 0..1 `drivers` (UNIQUE user_id)
- `users` 1 — N `rides` (as passenger)
- `drivers` 1 — N `rides` (as assigned driver)
- `drivers` 1 — N `vehicles`; `vehicles` 1 — N `rides`
- `rides` 1 — 1 `payments`; `rides` 1 — N `ride_status_history`, `ride_declines`, `ratings`, `complaints`
- `rides` N — 1 `fare_settings` (snapshot reference), `payment_methods`, `landmarks` (×2 nullable)
- `users` 1 — N `ratings`, `complaints` (complainant), `complaints` (handler, nullable), `fare_settings` (updater), `alternative_transport` (creator)

### 5.4 ERD (Mermaid syntax)

Paste into <https://mermaid.live> or a Mermaid-enabled editor to render (the in-app Markdown preview does not execute Mermaid).

```mermaid
erDiagram
    USERS ||--o| DRIVERS : "profiles as"
    USERS ||--o{ RIDES : "requests as passenger"
    DRIVERS ||--o{ RIDES : "serves"
    DRIVERS ||--o{ VEHICLES : "registers"
    VEHICLES ||--o{ RIDES : "is used for"
    RIDES ||--o| PAYMENTS : "is billed by"
    PAYMENT_METHODS ||--o{ RIDES : "selected for"
    PAYMENT_METHODS ||--o{ PAYMENTS : "settles via"
    RIDES ||--o{ RIDE_STATUS_HISTORY : "logs transitions"
    RIDES ||--o{ RIDE_DECLINES : "declined by drivers"
    RIDES ||--o{ RATINGS : "receives"
    USERS ||--o{ RATINGS : "writes / receives"
    RIDES ||--o{ COMPLAINTS : "may concern"
    USERS ||--o{ COMPLAINTS : "files / handles"
    FARE_SETTINGS ||--o{ RIDES : "prices snapshot"
    USERS ||--o{ FARE_SETTINGS : "maintains"
    LANDMARKS ||--o{ RIDES : "referenced as endpoints"
    USERS ||--o{ ALTERNATIVE_TRANSPORT : "maintains"
    USERS ||--o{ RIDE_STATUS_HISTORY : "triggers"

    USERS {
        int user_id PK
        varchar full_name
        varchar email UK
        varchar phone UK
        varchar password_hash
        enum role
        enum account_status
        datetime created_at
        datetime updated_at
    }
    DRIVERS {
        int driver_id PK
        int user_id FK,UK
        varchar license_number UK
        enum approval_status
        enum availability
        varchar photo_path
        decimal rating_avg
        int rating_count
    }
    VEHICLES {
        int vehicle_id PK
        int driver_id FK
        varchar plate_number UK
        varchar make
        varchar model
        int year
        varchar color
        enum category
        varchar image_path
        enum status
    }
    FARE_SETTINGS {
        int fare_setting_id PK
        decimal base_fare
        decimal price_per_km
        decimal price_per_minute
        decimal booking_fee
        decimal service_fee_percent
        decimal min_fare
        decimal avg_speed_kmh
        tinyint is_active
        int updated_by FK
    }
    LANDMARKS {
        int landmark_id PK
        varchar name
        varchar area
        decimal latitude
        decimal longitude
        tinyint is_active
    }
    PAYMENT_METHODS {
        int method_id PK
        varchar code UK
        varchar name
        tinyint is_active
        int sort_order
    }
    RIDES {
        int ride_id PK
        int passenger_id FK
        int driver_id FK
        int vehicle_id FK
        varchar pickup_location
        varchar destination_location
        decimal estimated_distance_km
        decimal estimated_duration_min
        int fare_setting_id FK
        decimal total_fare
        int payment_method_id FK
        enum status
        datetime requested_at
        datetime completed_at
    }
    RIDE_STATUS_HISTORY {
        int history_id PK
        int ride_id FK
        enum from_status
        enum to_status
        int changed_by FK
        varchar note
        datetime created_at
    }
    RIDE_DECLINES {
        int decline_id PK
        int ride_id FK
        int driver_id FK
        varchar reason
        datetime created_at
    }
    PAYMENTS {
        int payment_id PK
        int ride_id FK,UK
        int payment_method_id FK
        decimal amount
        enum status
        varchar transaction_reference
        tinyint is_simulated
        datetime paid_at
    }
    RATINGS {
        int rating_id PK
        int ride_id FK
        int rater_id FK
        int ratee_id FK
        enum rater_role
        tinyint stars
        varchar comment
    }
    COMPLAINTS {
        int complaint_id PK
        int complainant_id FK
        int against_user_id FK
        int ride_id FK
        varchar category
        enum priority
        enum status
        text resolution_notes
        int handled_by FK
    }
    ALTERNATIVE_TRANSPORT {
        int alt_id PK
        enum type
        varchar provider_name
        varchar start_location
        varchar end_location
        int estimated_duration_min
        decimal estimated_cost
        enum data_source
        tinyint is_active
        int created_by FK
    }
```

### 5.5 State machines (enforced in PHP by a central transition map)

**Ride status**
```
pending ──accept(driver)──▶ accepted ──driver──▶ driver_arriving ──driver──▶ in_progress ──driver──▶ completed
   │                            │                     │
   ├─cancel(passenger)          ├─cancel(passenger)  ├─cancel(passenger/driver)
   └─cancel(admin, reason)      └─cancel(admin)      └─cancel(admin)
                    (any cancelled transition sets cancelled_by + reason; completed is terminal)
```
- Allowed: `pending→accepted|cancelled`, `accepted→driver_arriving|cancelled`, `driver_arriving→in_progress|cancelled`, `in_progress→completed` (cancel by admin only, with reason). Backward/skipped transitions → 409 error.

**Driver availability:** `offline ⇄ available` (driver toggle, AJAX); `available → on_trip` (accept, transactional); `on_trip → available` (complete/cancel, transactional).

**Driver approval:** `pending → approved → suspended → approved`.

**Complaint:** `open → under_review → resolved|rejected → closed` (resolving/rejecting requires notes).

**Payment:** `pending → simulated_paid|cancelled`; `simulated_paid → refunded` (documented rule: refund only for admin-cancelled paid rides).

---

## 6. MVC Architecture

### 6.1 Pattern and request lifecycle

Genuine custom MVC with a front controller, no framework. `mod_rewrite` sends every request to `public/index.php`.

1. `.htaccess` → `public/index.php` (front controller, the **only** executable entry point).
2. Bootstrap: error settings, timezone, autoloader (simple PSR-4-style `spl_autoload_register` for `App\`), config load, session start (secure settings), CSRF token check-prep.
3. `App` builds a `Request` (method, path, query, body, JSON body, files, headers).
4. `Router` matches path + verb against the route tables (`routes/web.php`, `routes/api.php`), extracting `{id}` params, and attaches the middleware chain.
5. Middleware runs in order: `Auth` → `Role` (per route role list) → `Csrf` (state-changing methods). Any failure returns redirect/403/419 (JSON for `/api/*`).
6. Controller method executes: validates input (`Validator`), calls Models/Services (business logic + SQL), never echoes HTML directly.
7. Result is rendered through a View (page) using the correct layout, or returned as a JSON envelope from an API controller (`Response::json`).
8. All uncaught `Throwable`s funnel to `ErrorHandler` → logged to `storage/logs/app.log` → generic 500 page/JSON.

### 6.2 Component responsibilities

**Core (`app/Core/`)**

| Class | Responsibility |
|---|---|
| `App` | Bootstrap, config, session init, dispatch to Router |
| `Router` | Route registration (GET/POST), `{param}` matching, middleware stack, dispatch, 404 |
| `Request` | Input access (`input()`, `all()`), JSON body parsing, files, headers, IP, method spoofing not needed |
| `Response` | `html()`, `json()`, `redirect()`, status codes, headers |
| `Controller` | Base: `view()`, `json()`, `redirect()`, `back()`, `authorize()`, `validateOrFail()` |
| `Model` | Base: PDO access via Database singleton, helpers (`find`, `all`, `paginate`, `transaction()`), no business logic leakage into views |
| `Database` | **Singleton**: private constructor, private static `$instance`, `getInstance()` returning one shared PDO with exception error mode + `EMULATE_PREPARES=false`; used by every Model |
| `View` | Renders PHP templates with layout, exposes `e()` escaping helper, `old()`/`errors()` flash repopulation |
| `Session` | Start with secure cookie params, get/set, flash messages, regenerate/destroy |
| `Validator` | Rule-based validation with field-level errors (`required|email|min:8|in:...|image_mime`) |
| `Csrf` | Token generation, storage in session, verification (form field or `X-CSRF-Token` header) |
| `Uploader` | Validated image storage (extension allow-list, `finfo` MIME, `getimagesize`, size cap, random name) |
| `ErrorHandler` | Converts exceptions to logged + friendly output (page vs JSON) |

**Middleware (`app/Middleware/`)**: `AuthMiddleware` (login required), `GuestMiddleware` (login/register pages only for guests), `RoleMiddleware` (role allow-list per route), `CsrfMiddleware`, `LoginThrottleMiddleware` (AUTH-06).

**Services (`app/Services/`)** — thin, testable business logic shared by web + API controllers:
`FareCalculator` (formula, haversine, ETA, breakdown), `DriverMatcher` (candidate query, accept/reject transactions), `RideWorkflow` (transition validation + side effects: history, payment settlement, availability release).

**Models (`app/Models/`)**: `User`, `Driver`, `Vehicle`, `Ride`, `RideStatusHistory`, `RideDecline`, `Payment`, `PaymentMethod`, `FareSetting`, `Landmark`, `Rating`, `Complaint`, `AlternativeTransport`, `AuditLog`. All SQL lives here (prepared statements only).

**Controllers (`app/Controllers/`)**: `HomeController`, `AuthController`, `PassengerController`, `DriverController`, `OperationsController`, `AdminController`, and `Api\` (`RideApiController`, `DriverApiController`, `FareApiController`, `StatsApiController`, `ComplaintApiController`). Each web controller has an API counterpart where AJAX is required — web and API controllers share Models/Services, so logic exists once.

**Views (`app/Views/`)**: layouts (`app`, `auth`, `dashboard`), partials (navbar, sidebar per role, flash, confirm-modal, pagination, ride-status-badge), folders `public/`, `auth/`, `passenger/`, `driver/`, `operations/`, `admin/`, `errors/`. Views contain presentation only; loops over prepared data; all dynamic output escaped.

### 6.3 Singleton usage (real, not decorative)

`Database::getInstance()` returns the single shared PDO. The base `Model` constructor obtains it, so **every** query in the system passes through the singleton's connection. Demonstration: two different models used in one request (e.g., `Ride` + `Payment`) share one connection object; a debug route during development proves `getInstance()` equality (removed before final delivery). Exception handling: connection failure → logged, generic 500 (never prints DSN/password).

### 6.4 Routing conventions

- Route definitions are data (arrays) in `routes/web.php` and `routes/api.php`: method, path, `Controller@method`, middleware, optional name.
- Path params `{id}` are validated as integers before reaching controllers.
- Unknown route → 404 page; unknown API route → JSON 404.
- State-changing actions are POST only (logout included); idempotent reads are GET.

### 6.5 JSON/AJAX contract

Uniform envelope:
`{ "success": true|false, "data": {...}|null, "message": "...", "errors": {"field": "..."} | null }`

Codes: 200 read/update, 201 created, 400 malformed, 401 unauthenticated, 403 unauthorized, 404 not found, 409 invalid state transition/conflict (e.g., driver already on trip), 419 CSRF failed, 422 validation errors (with per-field `errors`), 500 server error.

Frontend: one `assets/js/core.js` provides `apiFetch(url, options)` handling CSRF header, JSON parsing, spinner, toasts, and session-expiry redirect; page scripts (`passenger.js`, `driver.js`, `operations.js`, `admin.js`) build on it. Empty results render explicit empty states; failures render inline alerts — no silent failures, no fake success.

### 6.6 Simulation transparency design

| Simulated feature | Implementation | Labeling |
|---|---|---|
| Distance | Haversine over landmark coordinates × road factor, else configured default | "Estimated distance" + note |
| ETA | Distance ÷ configured speed + pickup buffer; recalculated per status stage | "Estimated arrival" badge |
| Tracking | Status timeline + stage progress bar + 10 s polling | Persistent "Simulated — no live GPS" badge |
| Payment | Method selected, no credentials, `is_simulated=1` | "SIMULATED" in every payment view |
| Alternative transport | Admin/seed-managed data | "Sample data — not live" |

---

## 7. Complete Folder Structure

```
GoTogether/
├── app/
│   ├── Core/                    App.php, Router.php, Request.php, Response.php, Controller.php,
│   │                            Model.php, Database.php, View.php, Session.php, Validator.php,
│   │                            Csrf.php, Uploader.php, ErrorHandler.php
│   ├── Controllers/             HomeController.php, AuthController.php, PassengerController.php,
│   │                            DriverController.php, OperationsController.php, AdminController.php
│   │   └── Api/                 RideApiController.php, DriverApiController.php, FareApiController.php,
│   │                            StatsApiController.php, ComplaintApiController.php
│   ├── Models/                  User, Driver, Vehicle, Ride, RideStatusHistory, RideDecline, Payment,
│   │                            PaymentMethod, FareSetting, Landmark, Rating, Complaint,
│   │                            AlternativeTransport, AuditLog   (.php each)
│   ├── Services/                FareCalculator.php, DriverMatcher.php, RideWorkflow.php
│   ├── Middleware/              AuthMiddleware.php, GuestMiddleware.php, RoleMiddleware.php,
│   │                            CsrfMiddleware.php, LoginThrottleMiddleware.php
│   └── Views/
│       ├── layouts/             app.php, auth.php, dashboard.php
│       ├── partials/            navbar.php, sidebar-{role}.php, flash.php, confirm-modal.php,
│       │                        pagination.php, status-badge.php, footer.php
│       ├── public/              home.php, alternatives.php
│       ├── auth/                login.php, register.php
│       ├── passenger/           dashboard.php, book.php, rides.php, ride-show.php, rate.php,
│       │                        complaints.php, complaint-form.php, payments.php, profile.php
│       ├── driver/              dashboard.php, requests.php, ride-show.php, vehicle.php,
│       │                        ratings.php, complaints.php, profile.php
│       ├── operations/          dashboard.php, rides.php, ride-show.php, complaints.php,
│       │                        complaint-show.php, drivers.php
│       ├── admin/               dashboard.php, users.php, user-form.php, drivers.php, vehicles.php,
│       │                        rides.php, ride-show.php, fare-settings.php, payment-methods.php,
│       │                        alternatives.php, alternative-form.php, complaints.php,
│       │                        complaint-show.php, ratings.php, reports.php, audit-logs.php
│       └── errors/              403.php, 404.php, 419.php, 500.php
├── config/
│   ├── app.php                  app name, base URL helper config, timezone, upload limits, session params
│   ├── database.php             DB credentials (git-ignored)
│   └── database.example.php     template committed to git
├── routes/
│   ├── web.php                  page routes
│   └── api.php                  JSON routes
├── database/
│   ├── schema.sql               tables, FKs, indexes (Phase B)
│   └── seed.sql                 demo data incl. 4 role accounts (Phase B)
├── public/                      ← the ONLY web-served directory
│   ├── index.php                front controller
│   ├── .htaccess                rewrite all → index.php
│   ├── assets/
│   │   ├── css/app.css          brand variables, components, responsive tweaks
│   │   ├── js/core.js           apiFetch, toasts, csrf, helpers
│   │   ├── js/passenger.js, driver.js, operations.js, admin.js, public.js
│   │   ├── images/              logo, placeholder-driver.svg, placeholder-vehicle.svg
│   │   └── vendor/bootstrap/    bootstrap.min.css, bootstrap.bundle.min.js (local copy, v5.3)
│   └── uploads/
│       ├── .htaccess            php_flag engine off / RemoveHandler — no script execution
│       ├── avatars/             driver profile photos (generated names)
│       └── vehicles/            vehicle photos (generated names)
├── storage/
│   └── logs/app.log             runtime log (git-ignored, folder kept via .gitkeep)
├── tests/
│   ├── run_smoke.php            PHP CLI smoke/assertion script (Phase B/C)
│   ├── concurrency_accept.php   two-parallel-accept race check
│   └── checklist.md             manual test matrix with expected results + executed status
├── docs/
│   ├── PHASE_A_PLANNING.md      this document
│   ├── ERD.md                   Mermaid ERD copy
│   └── GRADING_MAP.md           (Phase D) criteria → files → demo steps → test evidence
├── .htaccess                    fallback shim: rewrite into public/, deny app|config|database|routes|storage|tests
├── .gitignore                   config/database.php, public/uploads/* (keep folders), storage/logs/*
└── README.md                    (Phase D) installation + demo + troubleshooting
```

Notes:
- Sensitive code (`app/`, `config/`, `database/`, `routes/`, `storage/`) is structurally outside `public/`; the root shim adds a second layer for the no-vhost layout.
- Bootstrap 5.3 is bundled locally for offline examination use; no CDN requirement.
- Views are grouped per role to keep the four dashboards and their authorization clearly separable.

---

## 8. Page & Route List

Type: **Page** = HTML view · **JSON** = AJAX endpoint. All POST/PUT/DELETE require CSRF (form token or `X-CSRF-Token`).

### 8.1 Public & authentication

| # | Method | Path | Handler | Access | Type |
|---|---|---|---|---|---|
| 1 | GET | `/` | HomeController@index | Public | Page |
| 2 | GET | `/alternative-transport` | HomeController@alternatives | Public | Page |
| 3 | GET | `/login` | AuthController@showLogin | Guest only | Page |
| 4 | POST | `/login` | AuthController@login | Guest only | Page (redirect) |
| 5 | GET | `/register` | AuthController@showRegister | Guest only | Page |
| 6 | POST | `/register` | AuthController@register | Guest only | Page (redirect) |
| 7 | POST | `/logout` | AuthController@logout | Authenticated | Redirect |

### 8.2 Passenger (`auth + role:passenger`)

| # | Method | Path | Handler | Type | Notes |
|---|---|---|---|---|---|
| 8 | GET | `/passenger/dashboard` | PassengerController@dashboard | Page | Active ride card, alternatives teaser |
| 9 | GET | `/passenger/book` | PassengerController@book | Page | Landmarks + payment methods |
| 10 | POST | `/passenger/rides` | PassengerController@storeRide | Page | No-JS fallback; shares service with #40 |
| 11 | GET | `/passenger/rides` | PassengerController@rides | Page | History, filter, pagination |
| 12 | GET | `/passenger/rides/{id}` | PassengerController@showRide | Page | Tracking page (if active) |
| 13 | POST | `/passenger/rides/{id}/cancel` | PassengerController@cancelRide | Redirect | Reason required |
| 14 | GET | `/passenger/rides/{id}/rate` | PassengerController@showRate | Page | Only when completed + within window |
| 15 | POST | `/passenger/rides/{id}/rate` | PassengerController@rate | Redirect | RATE-01/03/05 |
| 16 | GET | `/passenger/complaints` | PassengerController@complaints | Page | Own list |
| 17 | GET | `/passenger/complaints/create` | PassengerController@showComplaintForm | Page | |
| 18 | POST | `/passenger/complaints` | PassengerController@storeComplaint | Redirect | |
| 19 | GET | `/passenger/payments` | PassengerController@payments | Page | Simulated payments list |
| 20 | GET | `/passenger/profile` | PassengerController@profile | Page | |
| 21 | POST | `/passenger/profile` | PassengerController@updateProfile | Redirect | |

### 8.3 Driver (`auth + role:driver`)

| # | Method | Path | Handler | Type | Notes |
|---|---|---|---|---|---|
| 22 | GET | `/driver/dashboard` | DriverController@dashboard | Page | Availability toggle widget |
| 23 | GET | `/driver/requests` | DriverController@requests | Page | Pending queue (excludes own declines) |
| 24 | GET | `/driver/rides/{id}` | DriverController@showRide | Page | Actions depend on status |
| 25 | POST | `/driver/rides/{id}/rate` | DriverController@ratePassenger | Redirect | RATE-02 |
| 26 | GET | `/driver/vehicle` | DriverController@vehicle | Page | Create/edit own vehicles |
| 27 | POST | `/driver/vehicle` | DriverController@saveVehicle | Redirect | Create or update own vehicle |
| 28 | POST | `/driver/vehicle/image` | DriverController@uploadVehicleImage | Redirect | UPLOAD-02 |
| 29 | GET | `/driver/ratings` | DriverController@ratings | Page | Received ratings + average |
| 30 | GET | `/driver/complaints` | DriverController@complaints | Page | |
| 31 | GET | `/driver/complaints/create` | DriverController@showComplaintForm | Page | |
| 32 | POST | `/driver/complaints` | DriverController@storeComplaint | Redirect | |
| 33 | GET | `/driver/profile` | DriverController@profile | Page | Photo upload, license info |
| 34 | POST | `/driver/profile` | DriverController@updateProfile | Redirect | Triggers UPLOAD-01 |

### 8.4 Operations (`auth + role:operations`)

| # | Method | Path | Handler | Type | Notes |
|---|---|---|---|---|---|
| 35 | GET | `/operations/dashboard` | OperationsController@dashboard | Page | Live stats refresh (AJAX) |
| 36 | GET | `/operations/rides` | OperationsController@rides | Page | Filters: status, date, driver |
| 37 | GET | `/operations/rides/{id}` | OperationsController@showRide | Page | History + payment |
| 38 | GET | `/operations/complaints` | OperationsController@complaints | Page | Queue, filters |
| 39 | GET | `/operations/complaints/{id}` | OperationsController@showComplaint | Page | Detail + decide panel |
| 40 | GET | `/operations/drivers` | OperationsController@drivers | Page | Availability/approval overview |

### 8.5 Administrator (`auth + role:admin`)

| # | Method | Path | Handler | Type | Notes |
|---|---|---|---|---|---|
| 41 | GET | `/admin/dashboard` | AdminController@dashboard | Page | Statistics + AJAX refresh |
| 42 | GET | `/admin/users` | AdminController@users | Page | Search/filter |
| 43 | GET | `/admin/users/create` | AdminController@showCreateUser | Page | Staff/any-role creation |
| 44 | POST | `/admin/users` | AdminController@storeUser | Redirect | |
| 45 | GET | `/admin/users/{id}/edit` | AdminController@editUser | Page | |
| 46 | POST | `/admin/users/{id}` | AdminController@updateUser | Redirect | Role change → audit |
| 47 | POST | `/admin/users/{id}/deactivate` | AdminController@deactivateUser | Redirect | Soft |
| 48 | GET | `/admin/drivers` | AdminController@drivers | Page | Approve/suspend |
| 49 | POST | `/admin/drivers/{id}/approval` | AdminController@setDriverApproval | Redirect | approved/suspended |
| 50 | GET | `/admin/vehicles` | AdminController@vehicles | Page | |
| 51 | POST | `/admin/vehicles/{id}` | AdminController@updateVehicle | Redirect | |
| 52 | POST | `/admin/vehicles/{id}/status` | AdminController@setVehicleStatus | Redirect | active/inactive |
| 53 | GET | `/admin/rides` | AdminController@rides | Page | All rides, filters |
| 54 | GET | `/admin/rides/{id}` | AdminController@showRide | Page | |
| 55 | POST | `/admin/rides/{id}/cancel` | AdminController@cancelRide | Redirect | Reason mandatory |
| 56 | GET | `/admin/fare-settings` | AdminController@fareSettings | Page | Active + history |
| 57 | POST | `/admin/fare-settings` | AdminController@updateFareSettings | Redirect | New version row |
| 58 | GET | `/admin/payment-methods` | AdminController@paymentMethods | Page | |
| 59 | POST | `/admin/payment-methods` | AdminController@storePaymentMethod | Redirect | Create |
| 60 | POST | `/admin/payment-methods/{id}` | AdminController@updatePaymentMethod | Redirect | Edit/toggle |
| 61 | POST | `/admin/payment-methods/{id}/delete` | AdminController@deletePaymentMethod | Redirect | Only if unreferenced; else block |
| 62 | GET | `/admin/alternatives` | AdminController@alternatives | Page | |
| 63 | GET | `/admin/alternatives/create` | AdminController@showCreateAlternative | Page | |
| 64 | POST | `/admin/alternatives` | AdminController@storeAlternative | Redirect | |
| 65 | GET | `/admin/alternatives/{id}/edit` | AdminController@editAlternative | Page | |
| 66 | POST | `/admin/alternatives/{id}` | AdminController@updateAlternative | Redirect | |
| 67 | POST | `/admin/alternatives/{id}/delete` | AdminController@deleteAlternative | Redirect | Confirm modal; hard delete allowed (unreferenced) |
| 68 | GET | `/admin/complaints` | AdminController@complaints | Page | |
| 69 | GET | `/admin/complaints/{id}` | AdminController@showComplaint | Page | |
| 70 | GET | `/admin/ratings` | AdminController@ratings | Page | Read-only |
| 71 | GET | `/admin/reports` | AdminController@reports | Page | Aggregates |
| 72 | GET | `/admin/reports/export` | AdminController@exportCsv | CSV stream | |
| 73 | GET | `/admin/audit-logs` | AdminController@auditLogs | Page | Optional (ADMIN-12) |

### 8.6 API / AJAX (JSON; every route validates role + ownership server-side)

| # | Method | Path | Handler | Access | Mandatory AJAX |
|---|---|---|---|---|---|
| 74 | GET | `/api/drivers/available` | Api\DriverApiController@available | Auth (passenger, ops, admin) | AJAX-01 |
| 75 | POST | `/api/fare/estimate` | Api\FareApiController@estimate | Public + auth | AJAX-07 |
| 76 | POST | `/api/rides` | Api\RideApiController@store | Passenger | AJAX-02 |
| 77 | GET | `/api/rides/{id}/track` | Api\RideApiController@track | Ride participants + ops + admin | AJAX-03 |
| 78 | GET | `/api/driver/requests` | Api\DriverApiController@pendingQueue | Driver | AJAX-07 |
| 79 | POST | `/api/driver/availability` | Api\DriverApiController@toggleAvailability | Driver | AJAX-04 |
| 80 | POST | `/api/driver/rides/{id}/accept` | Api\DriverApiController@accept | Driver | MATCH-03 |
| 81 | POST | `/api/driver/rides/{id}/reject` | Api\DriverApiController@reject | Driver | MATCH-04 |
| 82 | POST | `/api/driver/rides/{id}/status` | Api\DriverApiController@updateStatus | Assigned driver | AJAX-03 |
| 83 | GET | `/api/admin/stats` | Api\StatsApiController@admin | Admin | AJAX-05 |
| 84 | GET | `/api/operations/stats` | Api\StatsApiController@operations | Operations | AJAX-05 |
| 85 | GET | `/api/complaints/{id}` | Api\ComplaintApiController@show | Ops/admin (owner read-only via page) | AJAX-06 |
| 86 | POST | `/api/complaints/{id}/status` | Api\ComplaintApiController@updateStatus | Ops/admin | AJAX-06 |

Mandatory interactions from the brief map 1:1: available drivers → #74; async ride submission → #76; status update without reload → #82 + #77; async availability → #79; dashboard stats → #83/#84; complaint load/update → #85/#86. Extra AJAX (#75, #78, #80, #81) strengthens the criterion.

Total: 73 page/action routes + 13 JSON endpoints.

---

## 9. Implementation Plan (Phase B)

Each step ends with a verification gate; nothing is marked done without executed evidence.

| Step | Deliverable | Verification gate |
|---|---|---|
| **B0** Skeleton & core | `public/index.php`, `.htaccess` (public + root shim), autoloader, `App`, `Router`, `Request`, `Response`, `Controller`, `Model`, `View`, `Session`, `Csrf`, `Validator`, `ErrorHandler`, config files, error views | Boot a test route; 404 page; forced exception → logged + friendly 500; no PHP warnings |
| **B1** Database | `schema.sql` (all tables, FKs, indexes, ENUMs) + `seed.sql` (4 role accounts with hashed passwords, drivers+vehicles, landmarks, fare settings, payment methods, alternative transport, sample rides/complaints/ratings) | Import into MySQL/MariaDB twice from scratch cleanly; FK/unique violation tests fail as intended |
| **B2** Database singleton + models | `Database`, base `Model`, all 14 models | CRUD round-trips via CLI test script using singleton; two models share one PDO |
| **B3** Authentication + RBAC + layouts | Auth controller/views, middleware, dashboard layouts, role sidebars, 403 page | Register (valid/invalid/duplicate), login (valid/wrong/suspended), logout, redirect-back, each role sees only own dashboard; direct URL as wrong role → 403 |
| **B4** Public site | Landing page, alternatives page (public), fare estimator UI | Public pages load with sample data badge; estimator returns breakdown via AJAX |
| **B5** Booking + fare | Book page (landmarks, methods), `FareCalculator`, ride store (web + API), fare snapshot, passenger dashboard/history/cancel, payments list | Booking creates ride+payment+history rows atomically; validation matrix passes; cancel rules respected |
| **B6** Driver module | Availability toggle (AJAX), pending queue (API+page), accept/reject transactions, `RideWorkflow` status transitions, ride detail, vehicle CRUD + image upload, profile + photo upload | Two concurrent accepts → exactly one winner; reject hides ride for that driver only; invalid transition → 409 |
| **B7** Tracking + payments | Tracking page + polling endpoint, status timeline, ETA recompute; payment settle on completion, refund rule on admin cancel | Polling stops at terminal state; completion flips payment + availability + unlocks rating; labels visible |
| **B8** Ratings | Both rating flows, duplicate prevention, aggregates on driver cards | Duplicate rating rejected (DB + app); averages update; non-participant blocked |
| **B9** Complaints | Passenger/driver submission + own list; ops/admin queue, detail (page + AJAX), status update with notes | Full lifecycle open→closed with notes required; AJAX update reflects without reload |
| **B10** Operations dashboard | Live stats, ride monitoring with filters, driver overview | Stats match DB counts; filters correct; read-only guarantees respected |
| **B11** Admin module | Users/drivers/vehicles/rides management, fare settings versioning, payment methods, alternatives CRUD, complaints oversight, reports + CSV, audit log (optional) | Each CRUD exercised; fare edit creates new version and old rides unchanged; CSV opens correctly |
| **B12** Security hardening pass | CSRF everywhere, escaping audit, upload hardening, session config, throttling, error masking, `.htaccess` protections, credential hygiene | Attack checklist: XSS payload inert, CSRF replays blocked, disguised PHP upload rejected, `.php` URL in uploads → 403, secrets not in repo |
| **B13** Testing & integration (Phase C) | `tests/run_smoke.php` executed; `tests/checklist.md` with real results; cross-check all routes/models/forms/endpoints | Every checklist row has executed status; failures fixed; unexecutable environment-specific steps explicitly marked "manual" |
| **B14** Final delivery (Phase D) | README, demo accounts, grading evidence map, 15-minute demo script, this plan's final architecture copy | Fresh-clone walkthrough on Windows/XAMPP from README alone |

Testing approach (honest by design): I will actually execute everything runnable in my Linux sandbox (PHP CLI + MariaDB + built-in server + curl, including the race-condition test). Windows/XAMPP-specific items (Apache vhost, `.htaccess` behavior) will be validated where possible and otherwise listed as **manual steps with expected results**, clearly marked as not executed by me. No test will be reported as passed without an executed run.

### 9.1 Grading-criteria traceability (planning-level map, expanded in Phase D)

| Criterion (marks) | Planned evidence files |
|---|---|
| Authentication (2) | `AuthController`, `User` model, `Session`, `Csrf`, auth views, `LoginThrottleMiddleware` |
| Authorization & Roles (2) | `AuthMiddleware`, `RoleMiddleware`, four route prefixes in `routes/web.php`, ownership checks, `errors/403.php` |
| MVC Pattern (2) | Entire `app/Core`, `app/Controllers`, `app/Models`, `app/Views` split; `public/index.php` front controller; `routes/*.php` |
| Singleton (2) | `app/Core/Database.php` + base `Model` using it in every query |
| CRUD (4) | 6 domains: users, vehicles, rides, complaints, fare settings, alternatives (admin+driver controllers, models, views) |
| Upload (1) | `app/Core/Uploader.php`, driver profile + vehicle image flows, `public/uploads/.htaccess`, display in 4 interfaces |
| AJAX (4) | 13 JSON endpoints, `public/assets/js/core.js` + per-role scripts, JSON envelope, server-side validation |
| User Interface (3) | Layouts + all role views, Bootstrap 5 local bundle, `app.css`, responsive dashboards, status badges, toasts |

---

## 10. Assumptions, resolved ambiguities, out-of-scope, risks

### 10.1 Assumptions (change now if you want different defaults)

1. **Locale:** English UI; currency **EGP**; city context **Ismailia** for landmarks, alternative transport, and demo data; timezone Africa/Cairo. All adjustable in seed/config during Phase B.
2. **Single role per account.** A driver is a user with role `driver` and a `drivers` row; driver accounts are approved by admin before appearing in the matching pool (seeded drivers are already approved).
3. **No email/SMS sending** (no SMTP dependency on exam day). Registration activates immediately; **password reset is admin-assisted** (admin sets a temporary password) — documented as a scope decision.
4. **Matching model:** broadcast-pending queue, first-accept-wins, transactional (MATCH-02/03). A fully automated nearest-driver dispatcher is explicitly out of scope; the simpler model is defensible and demonstrable.
5. **Distance is simulated** via landmark coordinates (haversine × road factor) or a configured default; no maps API (no paid services allowed).
6. **Tracking is simulated** (status timeline + progress + ETA), clearly labeled; no GPS claims.
7. **Payments are simulated**, no credentials collected; cash handled as "paid at completion".
8. **One active ride per passenger and per driver**, enforced transactionally.
9. **Deletion policy:** rides/payments/ratings/complaints never hard-deleted; users/vehicles/payment methods deactivate; alternative transport and unused payment methods may be hard-deleted with confirmation when unreferenced.
10. **Demo accounts** (Phase B seed): one account per role; credentials documented in README only (not in code comments), passwords hashed.
11. **Reserved demo accounts & vhost name** (`gotogether.local`) are placeholders you may rename at approval.
12. **Browser support:** latest Chrome/Edge/Firefox; no IE.

### 10.2 Explicitly out of scope (stated to keep the project honest)

Real GPS/geolocation, real maps, payment gateways, SMS/email delivery, push notifications, websockets, native mobile apps, multi-language, promo codes, ride sharing (pooling) logic, driver payout accounting, load balancing, CI pipelines, unit-test framework (assertions are plain PHP scripts).

### 10.3 Risks and mitigations

| Risk | Mitigation |
|---|---|
| Scope creep across 4 roles | Strict route list above is the contract; extra features only after B13 is green |
| Race conditions on accept | DB transaction + `FOR UPDATE` + concurrency test (B6/B13) |
| Upload-based attacks | Triple validation, random names, execution disabled in uploads, tested with a disguised PHP payload |
| XAMPP path/config differences | Two deployment layouts + README troubleshooting + config check page |
| "Looked tested but wasn't" | Executed-only test evidence; manual steps labeled as such |
| Environment drift between my sandbox and your Windows XAMPP | PHP ≥ 8.1 compatible code, no platform-specific functions, documented manual verification of Apache-specific behavior |

---

## 11. Approval checkpoint

On approval I will begin **exactly at Step B0** and proceed step by step, presenting each file with its path, full source, responsibility, dependencies, and how to test it — maintaining the route names, table/column names, and folder paths fixed in this document.

**Deliverable of this phase:** this planning document only. No application code, SQL, README, or seed data has been produced.
