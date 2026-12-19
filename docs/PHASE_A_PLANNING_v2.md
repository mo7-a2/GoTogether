# GoTogether — Phase A: Planning & Architecture (Revision v2.0)

**Project:** GoTogether — Ride Booking & Local Mobility Platform
**Module:** SW302 Web Engineering — individual practical project
**Status:** Phase A **revision** for approval. **No PHP, SQL, HTML, CSS, or JavaScript has been written.**
**Supersedes:** `docs/PHASE_A_PLANNING.md` (v1.0)
**Stack (unchanged):** Native PHP 8.1+ · MySQL/MariaDB · Bootstrap 5 · Fetch API · custom MVC · PDO Singleton · Windows + XAMPP

---

## 1. Summary of changes from v1.0

| # | Your revision request | What changed in v2.0 |
|---|---|---|
| 1 | **Control project scope** | Routes reduced **86 → 62** (73 → 50 page/action routes; 13 → 12 JSON endpoints). Enterprise/optional features removed (audit log, CSV export, payment-method admin CRUD, admin ratings overview, duplicate admin monitoring pages, ops driver directory, landmarks admin CRUD, standalone payments page, separate profile pages, separate complaint-create pages, separate driver-requests page). Modules merged where the brief gives two roles the same capability (shared complaints pages, shared `/operations` monitoring for Operations **and** Admin). Every remaining route maps to a graded requirement (§2, §11). |
| 2 | **Remove unconfirmed geography** | No city is hardcoded. A new `settings` table (admin-editable) stores the **demonstration city name**, currency, and demo-mode notice; seed data uses clearly labeled `is_demo` landmarks and `data_source = sample` alternatives. The default seed value is a neutral placeholder ("Demo City") until you confirm a city (§16). |
| 3 | **Database review** | Payment method stored **once**, in `payments` only (removed from `rides`); `rides` keeps a full fare/currency snapshot. Relationship and FK list written out explicitly; a **deletion-policy table** added. "One active ride" rules are enforced by **application transactions plus DB-level generated-column unique indexes** (portable on MySQL 5.7+/MariaDB 10.2+). Rating validity rules made explicit. New `settings` table; `audit_logs` removed (§8). |
| 4 | **Driver privacy** | Available-drivers endpoint is now **role-aware**: guests/passengers receive only **aggregate availability** (counts by vehicle category); full driver lists are returned only to Operations/Admin. A ride's driver/vehicle details are disclosed to the passenger **only after acceptance**. A data-visibility matrix defines exactly which fields each role sees when (§7). Matching and availability logic remain entirely server-side. |
| 5 | **Deployment security** | **Apache Virtual Host with `DocumentRoot …/public` is the recommended and primary method**, documented step by step. The XAMPP-`htdocs` fallback uses a root rewrite shim with explicit deny rules; a verification matrix states the exact URLs that must return 403 and how to prove it (§14). |
| 6 | **Simpler implementation plan** | 15 micro-steps replaced by **7 reviewable phases (P1–P7)**, each with objective, files produced, verification checklist, and a **review stop** before the next phase begins (§12). |
| 7 | **Preserve academic requirements** | All eight SW302 criteria retained, each now documented with **implementation files, how it works, how to test, and how to demonstrate it in the 15-minute exam**, including suggested time slots (§13). No criterion was weakened by the scope cuts. |

Other v2.0 changes worth noting:

- Route IDs (`R1–R50`, `A1–A12`) are fixed in §11 and will be referenced unchanged throughout Phase B.
- Functional-requirement IDs from v1.0 were kept where still applicable, so traceability carries forward; requirements for removed features were deleted, not silently weakened.
- The ride tariff now includes `default_distance_km` in `fare_settings` so fare estimation has a defined fallback when landmarks are not used.
- Driver phone numbers are not shown to passengers at any stage (unnecessary disclosure for a booking demo); Operations/Admin retain full contact visibility for support (complaint handling).

---

## 2. Controlled scope

### 2.1 Core scope (kept — directly graded)

| Priority | Module | Requirement IDs | Why it stays |
|---|---|---|---|
| 1 | Authentication | AUTH-01…09 | Criterion 1 (2 marks) |
| 2 | Roles & access control | RBAC-01…05 | Criterion 2 (2 marks) |
| 3 | Ride booking & driver matching | BOOK, FARE, MATCH | Core platform behaviour; supports AJAX & transactions |
| 4 | Trip status management & simulated tracking | TRIP, TRACK | Brief modules 3–4 |
| 5 | Fare estimation (configurable) | FARE-01…04 | Brief module 5 |
| 6 | Simulated payments | PAY-01…05 | Brief module 6 |
| 7 | Ratings & reviews | RATE-01…05 | Brief module 7 |
| 8 | Complaints | COMP-01…05 | Brief module 8; CRUD evidence |
| 9 | Alternative transportation | ALT-01…04 | Project identity; CRUD evidence |
| 10 | Admin management (users, drivers, vehicles, fare, alternatives, settings, statistics) | ADMIN-01…09 | Brief admin list; CRUD evidence |
| Cross-cutting | File uploads, AJAX, CRUD, MVC, Singleton, UI | UPLOAD, AJAX | Grading criteria 3–8 |

### 2.2 Deliberately removed or cut (with rationale)

| Removed from v1.0 | Rationale | Graded requirement affected? |
|---|---|---|
| Audit log module + `audit_logs` table | Enterprise-level; no criterion depends on it | No |
| CSV report export | Extra delivery format, not graded; dashboard stats cover "statistics and reports" | No |
| Admin CRUD for payment methods | Brief only requires *configured* methods; seeds provide Cash + Simulated Card, typed as `cash` / `simulated_card` | No |
| Admin ratings overview page | Ratings criterion needs submission, duplicate prevention, and average display — kept on driver cards/dispatch views | No |
| Separate admin rides/complaints pages | Admin has the same "monitor/review" capability as Operations in the brief → shared `/operations` pages with role-gated actions | No (RBAC still enforced per action) |
| Operations "drivers directory" page | Not required by brief; availability is visible on dashboards/API instead | No |
| Landmarks admin CRUD | Landmarks are demonstration reference data (`is_demo = 1`), managed via seed | No |
| Standalone passenger payments page | Payment status shown on ride list/detail (simulated label preserved) | No |
| Passenger profile page, driver-requests page, standalone complaint-create pages | Folded into existing pages (dashboard/rides/detail, inline forms) | No |
| Duplicate no-JS POST endpoints for AJAX-first actions (booking submit, status update, accept/reject, availability) | One implementation path per action keeps the code honest and testable; classic forms retained for cancel, rate, complaints, and all admin CRUD | No — AJAX criterion strengthened, CRUD criterion intact |

Everything listed in §11 is implemented and testable. Nothing outside it is promised.

---

## 3. System requirements

### 3.1 Software

| Component | Minimum | Target (exam environment) |
|---|---|---|
| XAMPP | 8.1.x | **8.2.x** (PHP 8.2, Apache 2.4, MariaDB, phpMyAdmin) |
| PHP | 8.1 | 8.2.x, native, no Composer |
| Database | MySQL 5.7 / MariaDB 10.2+ | XAMPP-bundled MariaDB (InnoDB, transactions, generated columns) |
| Web server | Apache 2.4 + `mod_rewrite` | Default XAMPP Apache |
| DB tool | phpMyAdmin | Import `schema.sql`, `seed.sql` |
| Editor / OS | VS Code, Windows 10/11 | Same |

PHP extensions required (all enabled by default in XAMPP): `pdo_mysql`, `fileinfo`, `mbstring`, `json`, `session`, `openssl`. No `gd`/`imagick` required. No Composer, no Node, no build step.

### 3.2 Runtime configuration

- **Demonstration city:** value of `settings.city_name` — **not hardcoded anywhere in code**. Every page that mentions the city reads the setting; seed landmarks carry `is_demo = 1` and belong to the configured demo area (placeholder until §16 is answered).
- Currency: `fare_settings.currency` (seed default `EGP`, changeable); timezone `Africa/Cairo` (config).
- Fully offline at runtime: Bootstrap 5.3 shipped locally under `public/assets/vendor/`; no maps, GPS, payment, SMS, or email APIs.

### 3.3 Deployment model (details in §14)

1. **Recommended (primary):** Apache Virtual Host → `DocumentRoot "…/GoTogether/public"`. Source, config, SQL, logs, tests physically outside the served root.
2. **Fallback:** project under `htdocs`, root `.htaccess` rewrite shim into `public/` plus explicit deny rules for `app/ config/ database/ routes/ storage/ tests/` and sensitive file extensions.

---

## 4. Functional requirements

### 4.1 Authentication (AUTH)

| ID | Requirement |
|---|---|
| AUTH-01 | Passenger self-registration: full name, email, phone, password + confirmation; server-side validation with field-level errors. |
| AUTH-02 | Duplicate email (case-insensitive) and duplicate phone rejected; friendly messages; DB unique constraints as backstop. |
| AUTH-03 | `password_hash()` storage; plaintext never stored/logged/displayed; `password_verify()` authentication. |
| AUTH-04 | Login regenerates the session ID; session stores only user id + role; generic "Invalid email or password" (no account enumeration); throttled (5 failed attempts / 10 min). |
| AUTH-05 | Suspended accounts cannot log in (clear message). |
| AUTH-06 | Logout is POST-only with CSRF; session destroyed and token rotated. |
| AUTH-07 | Protected-page redirect returns the user to the originally requested URL after login. |

### 4.2 Roles & authorization (RBAC)

| ID | Requirement |
|---|---|
| RBAC-01 | Four roles (passenger, driver, operations, admin), **four distinct dashboards**, role-specific navigation. |
| RBAC-02 | Every non-public route passes server-side Auth + Role middleware; hiding UI is never the control. |
| RBAC-03 | Unauthorized access → 403 page (JSON 403 for `/api/*`). |
| RBAC-04 | Ownership checks: passenger → own rides/complaints; driver → own vehicles, assigned rides; shared `/operations` pages allow roles `[operations, admin]` with per-action gates (force-cancel = admin only). |
| RBAC-05 | Identity/role taken only from session; never from submitted IDs or hidden fields. |

### 4.3 Booking & fare (BOOK, FARE)

| ID | Requirement |
|---|---|
| BOOK-01 | Passenger enters pickup + destination as free text, or selects an `is_demo` landmark pair for a simulated distance; pickup ≠ destination validated. |
| BOOK-02 | Passenger selects an **active** payment method (server-validated; inactive/missing rejected). |
| BOOK-03 | Live fare + ETA estimate via AJAX before submission (debounced). |
| BOOK-04 | Async submission (A3) returns ride id, status `pending`, fare breakdown; one active (non-terminal) ride per passenger enforced. |
| BOOK-05 | Passenger can cancel `pending` / `accepted` / `driver_arriving` rides with a reason; `in_progress` is admin-only. History is preserved. |
| FARE-01 | `total = max(min_fare, base_fare + distance × price_per_km + duration × price_per_minute + booking_fee + service_fee_percent × subtotal)`; components stored separately. |
| FARE-02 | Admin edits create a **new active fare-settings version** (old row deactivated, history kept); only one active row possible (enforced by generated-column unique + transaction). |
| FARE-03 | Each ride stores an immutable snapshot (settings id, distance/duration estimates, fee components, total, currency). Later price changes never rewrite the past. |
| FARE-04 | Distance = haversine over landmark coordinates × documented road factor; fallback = `fare_settings.default_distance_km`. All pre-trip amounts labeled **estimates** with a visible breakdown. |

### 4.4 Driver matching & privacy (MATCH)

| ID | Requirement |
|---|---|
| MATCH-01 | Eligible pool = approved drivers with `availability = available`. Candidate query runs **server-side only**. |
| MATCH-02 | Model: `pending` rides form a broadcast queue visible to eligible drivers (excluding those who declined); first to accept wins; queue ordering deterministic (rating, then fewest active rides). Documented simplification of dispatch. |
| MATCH-03 | Accept is atomic: transaction + row locks; ride re-checked `pending`, driver re-checked available with no active ride; ride/driver/history updated and committed together. DB-generated unique indexes backstop the "one active ride per driver/passenger" rule. |
| MATCH-04 | Reject records `ride_declines` for that driver (ride remains `pending` for others) and returns success via AJAX. |
| MATCH-05 | No-driver case: passenger tracking shows "waiting for a driver" and surfaces alternative transport options — no fake assignment. |
| MATCH-06 | Passengers/guests never receive driver lists or identities; they get aggregate availability counts only. Driver/vehicle data reaches the passenger **only after acceptance** (see §7). |

### 4.5 Trip workflow & simulated tracking (TRIP, TRACK)

| ID | Requirement |
|---|---|
| TRIP-01 | Statuses: `pending → accepted → driver_arriving → in_progress → completed`, plus `cancelled`; transitions validated against a central map; invalid → 409. |
| TRIP-02 | Only the assigned driver advances status; passenger is read-only. |
| TRIP-03 | Every transition appends `ride_status_history` (from, to, actor, note, time) rendered as a timeline. |
| TRIP-04 | Completion settles the simulated payment, releases the driver (`on_trip → available`), stamps `completed_at`, unlocks ratings — in one transaction. |
| TRIP-05 | Cancellation records actor + reason, releases the driver, updates payment status per documented rule. |
| TRACK-01 | Tracking page: endpoints, timeline, assigned driver + vehicle (post-acceptance only), ETA, stage progress bar. |
| TRACK-02 | ~10 s AJAX polling updates status/ETA/timeline without reload; polling stops at terminal status. |
| TRACK-03 | Persistent badge: **"Simulated tracking — no live GPS."** ETA = remaining-distance fraction ÷ `avg_speed_kmh` + pickup buffer; fractions by stage documented in code comments and README. |
| TRACK-04 | Tracking data restricted to the ride's passenger, assigned driver, Operations and Admin (A4 enforces this). |

### 4.6 Simulated payments (PAY)

| ID | Requirement |
|---|---|
| PAY-01 | Methods configured in `payment_methods` (seed: Cash `kind=cash`, Simulated Card `kind=simulated_card`); only active methods selectable. |
| PAY-02 | Booking creates one `payments` row (1:1 with ride, unique ride_id) with status `pending`, amount = fare snapshot total, method FK, generated reference `SIM-<date>-<seq>`. |
| PAY-03 | On completion: cash → `simulated_paid` ("cash collected"); simulated card → `simulated_paid`. The word **SIMULATED** is displayed in every payment view; no credentials are ever requested or stored. |
| PAY-04 | Passenger cancel before acceptance → payment `cancelled`; admin force-cancel after payment → `refunded` with reason. No payout or gateway integration exists or is claimed. |

### 4.7 Ratings (RATE)

| ID | Requirement |
|---|---|
| RATE-01 | After `completed`: passenger rates driver (1–5 stars, optional ≤500-char comment) from the ride page (R13). |
| RATE-02 | Driver rates passenger (R18). |
| RATE-03 | Duplicate prevention: UNIQUE (`ride_id`, `rater_role`) in DB **and** an application check; non-participants and non-completed rides rejected. |
| RATE-04 | Ratee must be the counterpart participant (validated server-side). Driver aggregates `rating_avg`/`rating_count` updated transactionally on insert; passenger average shown to drivers on the trip page. |

### 4.8 Complaints (COMP)

| ID | Requirement |
|---|---|
| COMP-01 | Passenger or driver files a complaint (category, subject, description, optional own ride) on the shared R14 page (inline form) — one route serves both roles with role-aware ride list. |
| COMP-02 | Complainant sees own complaints + status + resolution notes (R14). Never hard-deleted. |
| COMP-03 | Operations/Admin queue (R28) filterable by status/priority/date; detail page (R29) + AJAX detail (A11) and status update (A12) with loading/empty/error states. |
| COMP-04 | Status flow `open → under_review → resolved | rejected → closed`; resolving/rejecting requires resolution notes; handler + timestamps recorded. |

### 4.9 Alternative transportation (ALT)

| ID | Requirement |
|---|---|
| ALT-01 | Admin CRUD (R43–R48): type (bus/metro/microbus/shared_van/other), provider, start/end, route description, estimated duration & cost, operating hours, notes, active flag, `data_source`. |
| ALT-02 | Public page (R2) lists active options, searchable by start/end, each entry badged **"Sample data — not live"** with `data_source = sample|manual` visible. |
| ALT-03 | Alternatives also surfaced to passengers awaiting a driver (MATCH-05) via link to R2. |

### 4.10 Administration (ADMIN)

| ID | Requirement |
|---|---|
| ADMIN-01 | Users (R31–R36): list/search/filter; create staff/any-role account; edit profile & role (audit-free but URL/role changes validated); deactivate (soft). No hard delete of users. |
| ADMIN-02 | Drivers (R37–R38): approve/suspend; view license, rating, availability. |
| ADMIN-03 | Vehicles (R39–R40): list/filter; correct data; activate/deactivate (soft delete). |
| ADMIN-04 | Rides monitoring (R25–R27, shared with Operations): filters, detail with timeline + payment; **admin-only** force-cancel with mandatory reason. |
| ADMIN-05 | Fare settings (R41–R42): view active + history; save creates a new version. |
| ADMIN-06 | Alternative transport (R43–R48): full CRUD; delete only unreferenced rows (ALT rows are reference data, hard delete allowed with confirmation). |
| ADMIN-07 | Complaints oversight (R28–R29 + A11/A12): same queue as Operations. |
| ADMIN-08 | Platform settings (R49–R50): demonstration city name, currency label, demo-mode notice — consumed site-wide. |
| ADMIN-09 | Dashboard statistics (R30 + A10): counts by status, completion %, simulated revenue, active drivers, open complaints; AJAX refresh without reload. |

### 4.11 File uploads (UPLOAD)

| ID | Requirement |
|---|---|
| UPLOAD-01 | Driver profile photo: JPG/PNG/WebP ≤ 2 MB; extension allow-list + `finfo` MIME + `getimagesize`; random unique filename; stored in `public/uploads/avatars/`. |
| UPLOAD-02 | Vehicle image: identical pipeline into `public/uploads/vehicles/`. |
| UPLOAD-03 | Replace = store new file, update DB, then unlink old (after success); server-generated names only (no path traversal). |
| UPLOAD-04 | Images displayed in driver profile, vehicle card, passenger ride page (post-acceptance), and admin lists; placeholder otherwise. |
| UPLOAD-05 | Ownership enforced (own driver profile/vehicle or admin); failures show field-level errors with no partial writes; `public/uploads/.htaccess` disables script execution. |

### 4.12 AJAX endpoints (AJAX) — final set

| ID | Interaction | Endpoint |
|---|---|---|
| AJAX-01 | Retrieve available drivers without reload — **role-aware**: aggregate counts for guests/passengers; full list for Operations/Admin (privacy per §7) | A2 `GET /api/availability/summary` |
| AJAX-02 | Submit ride request asynchronously | A3 `POST /api/rides` |
| AJAX-03 | Update ride status without page refresh + live tracking poll | A9 `POST /api/driver/rides/{id}/status`, A4 `GET /api/rides/{id}/track` |
| AJAX-04 | Toggle driver availability asynchronously (optimistic UI + rollback) | A6 `POST /api/driver/availability` |
| AJAX-05 | Retrieve updated dashboard statistics | A10 `GET /api/stats` (role-scoped payload) |
| AJAX-06 | Load and update complaint information asynchronously | A11 `GET /api/complaints/{id}`, A12 `POST /api/complaints/{id}/status` |
| AJAX-07 | Additional: live fare/ETA estimate; driver queue refresh; accept/reject | A1, A5, A7, A8 |

All endpoints return the JSON envelope (§9.4), validate server-side, and require the CSRF header on state-changing calls.

---

## 5. Non-functional requirements

| ID | Category | Requirement | Verification |
|---|---|---|---|
| NFR-01 | Security | All SQL via PDO prepared statements; zero concatenated SQL | `' OR 1=1 --` inputs; code review |
| NFR-02 | Security | Single escaping helper (`e()`) in all views | Stored-XSS test renders inert |
| NFR-03 | Security | CSRF token on every state-changing request (field or `X-CSRF-Token`), rotated at login/logout | Replay without token → 419 |
| NFR-04 | Security | Session: `httponly`, `samesite=Lax`, `use_strict_mode`, regeneration on privilege change | Inspect cookies; login rotates ID |
| NFR-05 | Security | Uploads: triple validation, random names, execution disabled, size cap | Disguised `.php` rejected; uploads `.php` → 403 |
| NFR-06 | Security | Authorization server-side per route + ownership; privacy rules §7 enforced at the serialization layer | Curl matrix by role; pre-acceptance payload audit |
| NFR-07 | Security | Credentials only in `config/database.php` (git-ignored; example file committed); no secrets in views/JS/logs | Repo grep |
| NFR-08 | Integrity | Accept/booking/rating aggregation inside transactions with row locks; race test proves single winner | `tests/concurrency_accept.php` |
| NFR-09 | Error handling | Exceptions → `storage/logs/app.log` + generic page/JSON; `display_errors=Off`; no stack traces to users | Forced failure test |
| NFR-10 | Usability | Responsive Bootstrap 5 at 360/768/1440 px; consistent badges, empty states, spinners, toasts; labeled inputs | Viewport checks |
| NFR-11 | Accessibility | Semantic structure, label binding, keyboard-operable flows, `aria-live` for async feedback, sufficient contrast | Keyboard-only booking test |
| NFR-12 | Performance | FKs indexed; paginated lists; aggregate SQL for stats; < 300 ms typical page locally | Timing log |
| NFR-13 | Maintainability | One class per file; no SQL in controllers/views; business logic in Models/Services; fixed route IDs | Structure walkthrough |
| NFR-14 | Data integrity | InnoDB FKs + unique constraints + generated-column guards; DECIMAL money only | Invalid-insert tests rejected by DB |
| NFR-15 | Transparency | Simulated distance/ETA/tracking/payments/alternatives labeled everywhere; no false GPS/payment claims | UI review |
| NFR-16 | Portability | Stock XAMPP, both deployment layouts, no absolute paths, MySQL 5.7+/MariaDB 10.2+ | Clean-install run |
| NFR-17 | Test evidence | Only executed tests reported; Windows/manual-only steps explicitly labeled | Test report |

---

## 6. Role permissions matrix

Legend: ✅ allowed · ❌ forbidden · **Own** = records owned by session user · **Assigned** = the ride assigned to that driver · **Shared** = page open to both Operations and Admin, actions gated individually.

| Capability | Guest | Passenger | Driver | Operations | Admin |
|---|:--:|:--:|:--:|:--:|:--:|
| Landing, public alternatives, public fare estimate (R1, R2, A1) | ✅ | ✅ | ✅ | ✅ | ✅ |
| Register / login (R3–R6) | ✅ | — | — | — | — |
| Logout (R7) | — | ✅ | ✅ | ✅ | ✅ |
| Passenger dashboard, book, ride list/detail (R8–R11) | ❌ | ✅ | ❌ | ❌ | ❌ |
| Cancel own ride (R12) | ❌ | Own, eligible states | ❌ | ❌ | via R27 only |
| Rate counterpart (R13, R18) | ❌ | Own completed rides | Assigned completed rides | ❌ | ❌ |
| File / view own complaints (R14–R15) | ❌ | ✅ | ✅ | ❌ | ❌ |
| Availability counts via A2 (aggregate) | ✅ | ✅ | — | ✅ full list | ✅ full list |
| Driver dashboard, own vehicle, profile, uploads (R16–R23) | ❌ | ❌ | ✅ | ❌ | ❌ |
| Accept/reject, status updates, availability toggle (A5–A9) | ❌ | ❌ | ✅ (Assigned) | ❌ | ❌ |
| Operations dashboard (R24) | ❌ | ❌ | ❌ | ✅ | ❌ |
| Monitor all rides + detail (R25–R26) | ❌ | ❌ | ❌ | ✅ | ✅ Shared |
| Force-cancel ride with reason (R27) | ❌ | ❌ | ❌ | ❌ | ✅ |
| Complaints queue/detail (R28–R29), AJAX load/update (A11–A12) | ❌ | ❌ | ❌ | ✅ | ✅ Shared |
| Admin dashboard + statistics (R30, A10) | ❌ | ❌ | ❌ | ❌ | ✅ |
| Manage users (R31–R36) | ❌ | ❌ | ❌ | ❌ | ✅ |
| Approve/suspend drivers (R37–R38) | ❌ | ❌ | ❌ | ❌ | ✅ |
| Manage vehicles (R39–R40) | ❌ | ❌ | ❌ | ❌ | ✅ |
| Fare settings (R41–R42) | ❌ | ❌ | ❌ | ❌ | ✅ |
| Alternative transport CRUD (R43–R48) | ❌ | ❌ | ❌ | ❌ | ✅ |
| Platform settings (R49–R50) | ❌ | ❌ | ❌ | ❌ | ✅ |

Enforcement layers: route middleware (role), controller ownership checks, model/service guards (transition map, participant checks), and DB constraints. Hiding buttons is never the control.

---

## 7. Data visibility & driver privacy rules

### 7.1 Visibility matrix

| Data element | Guest | Passenger | Driver | Operations / Admin |
|---|:--:|:--:|:--:|:--:|
| Available-driver **counts** by vehicle category (A2) | ✅ | ✅ | — | ✅ |
| Available-driver **list** (name, vehicle, rating) | ❌ | ❌ | ❌ | ✅ A2 full payload |
| Driver identity/photo/rating/vehicle details | ❌ | **Only if assigned to own ride, status ≥ `accepted`** | Own record + assigned-ride passenger info | ✅ |
| Driver phone / email | ❌ | ❌ (never, any stage) | Own | ✅ |
| Passenger identity to driver | ❌ | — | **Only after accepting** (first name + rating) | ✅ |
| Passenger phone / email | ❌ | — | ❌ | ✅ |
| Pickup/destination in driver queue (pre-accept) | ❌ | — | ✅ (endpoints, distance, fare — no identity) | ✅ |
| Ride payment + fare snapshot | ❌ | Own rides | Assigned rides (amount only) | ✅ |

### 7.2 Rules encoded in the implementation

1. `AvailabilityApiController` branches on session role: aggregate counters for public/passenger; detailed rows only for `operations`/`admin`.
2. `RideApiController@track` (A4) and the ride detail views serialize driver/vehicle fields only when `ride.driver_id IS NOT NULL` **and** status ∈ {accepted, driver_arriving, in_progress, completed}; otherwise `driver: null` with status `pending`.
3. Matching (candidate query, accept locking, decline filtering) executes exclusively in `DriverMatcher` on the server; the client never receives a candidate list for passengers.
4. Controllers never echo request-supplied role/user IDs; all identity from session.

---

## 8. Database design (revised)

### 8.1 Conventions

InnoDB, `utf8mb4_unicode_ci` (case-insensitive email uniqueness); `snake_case`; `*_id` PKs; `*_at` timestamps; money `DECIMAL(10,2)`; percentages `DECIMAL(5,2)`; coordinates `DECIMAL(9,6)`; status `ENUM` values also validated in PHP; **all FK actions `ON DELETE RESTRICT`, `ON UPDATE RESTRICT`** (no cascades); every table has `created_at`, mutable tables `updated_at`.

### 8.2 Tables (14)

#### `users` — single identity table, all roles
- **PK** `user_id`; **UNIQUE** `email` (lowercased), `phone`; **INDEX** `role`, `account_status`.
- Columns: full_name, email, phone, password_hash, role ENUM(passenger|driver|operations|admin), account_status ENUM(active|suspended), last_login_at, timestamps.
- No FKs. No hard delete ever (suspend instead).
- Relationships: 1 → 0..1 `drivers`; 1 → N `rides` (passenger); 1 → N `ratings`; 1 → N `complaints`; 1 → N `fare_settings`/`alternative_transport`/`settings` as maintainer.

#### `drivers` — driver profile, 1:1 with a `users` row
- **PK** `driver_id`; **UNIQUE** `user_id` (enforces 1:1), `license_number`; **INDEX** `(availability, approval_status)` (matching query), `availability`.
- Columns: license_number, approval_status ENUM(pending|approved|suspended), availability ENUM(offline|available|on_trip), photo_path, rating_avg, rating_count, total_trips, timestamps.
- **FK** user_id → users (RESTRICT, UNIQUE).
- `availability` is the single matching source of truth; changed only inside ride transactions or by R23 (AJAX) with ownership.

#### `vehicles`
- **PK** `vehicle_id`; **UNIQUE** `plate_number`; **INDEX** `driver_id`, `status`.
- Columns: driver_id, make, model, year, color, plate_number, capacity, category ENUM(economy|comfort|van), image_path, status ENUM(active|inactive).
- **FK** driver_id → drivers.
- Never hard-deleted while referenced by rides; deactivate instead.

#### `payment_methods` (seed-managed reference data)
- **PK** `method_id`; **UNIQUE** `code`; **INDEX** `(is_active, sort_order)`.
- Columns: code, name, **kind ENUM(cash|simulated_card)**, description, is_active, sort_order.
- No admin CRUD in v2 (scope cut); the `kind` column replaces the old `is_simulated` flag — simulation is a property of the method, not duplicated per payment.

#### `fare_settings` — versioned tariff, at most one active row
- **PK** `fare_setting_id`; **INDEX** `is_active`; **UNIQUE generated column** `active_marker` (value `1` when active, else NULL) → guarantees a single active version at DB level.
- Columns: currency, base_fare, price_per_km, price_per_minute, booking_fee, service_fee_percent, min_fare, cancellation_fee, avg_speed_kmh, pickup_buffer_minutes, **default_distance_km** (fallback distance), is_active, effective_from, updated_by, timestamps.
- **FK** updated_by → users.
- Updates = insert new version + deactivate old (one transaction); historical rows referenced by rides.

#### `landmarks` — demonstration reference data
- **PK** `landmark_id`; **INDEX** `area`, `is_active`; columns incl. name, area, latitude, longitude, is_active, **is_demo**.
- Seed rows for the configured demonstration city are `is_demo = 1` and labeled as demonstration data. No admin CRUD.

#### `rides` — core transactional table
- **PK** `ride_id`; **INDEX** `(passenger_id, status)`, `(driver_id, status)`, `(status, requested_at)`, `requested_at`.
- **UNIQUE generated columns:** `active_passenger_id` (= passenger_id when status ∈ pending/accepted/driver_arriving/in_progress, else NULL) and `active_driver_id` (= driver_id when status ∈ accepted/driver_arriving/in_progress, else NULL). Because unique indexes ignore NULLs, these enforce **one non-terminal ride per passenger** and **one active ride per driver** at DB level.
- Columns: passenger_id, driver_id (NULL until accepted), vehicle_id (NULL until accepted), pickup_location, pickup_landmark_id, destination_location, destination_landmark_id, estimated_distance_km, estimated_duration_min, **currency**, fare_setting_id, base_fare_snapshot, distance_fare_snapshot, duration_fare_snapshot, fees_snapshot, total_fare, status ENUM(pending|accepted|driver_arriving|in_progress|completed|cancelled), cancellation_reason, cancelled_by, requested_at, accepted_at, started_at, completed_at, cancelled_at.
- **FKs:** passenger_id → users; driver_id → drivers; vehicle_id → vehicles; pickup/destination_landmark_id → landmarks (nullable); fare_setting_id → fare_settings; cancelled_by → users (nullable).
- **No `payment_method_id` here** — the method lives only in `payments` (see 8.3).

#### `ride_status_history` — append-only audit trail
- **PK** `history_id`; **INDEX** `(ride_id, created_at)`.
- Columns: ride_id, from_status (NULL for initial), to_status, changed_by (NULL = system), note, created_at.
- **FKs** ride_id → rides; changed_by → users. Never updated/deleted.

#### `ride_declines`
- **PK** `decline_id`; **UNIQUE** `(ride_id, driver_id)`; **INDEX** `driver_id`.
- **FKs** ride_id → rides; driver_id → drivers. Needed so "reject" is honest per-driver without affecting others.

#### `payments` — 1:1 settlement record (simulated)
- **PK** `payment_id`; **UNIQUE** `ride_id`; **INDEX** `status`, `payment_method_id`.
- Columns: ride_id, **payment_method_id** (the only place the method is stored), amount, status ENUM(pending|simulated_paid|failed|refunded|cancelled), transaction_reference, paid_at, notes, timestamps.
- **FKs** ride_id → rides (UNIQUE); payment_method_id → payment_methods.
- **No card fields exist in the schema.** No `is_simulated` column — simulation is derived from `payment_methods.kind` and labeled in the UI.

#### `ratings`
- **PK** `rating_id`; **UNIQUE** `(ride_id, rater_role)`; **INDEX** `ratee_id`, `stars`.
- Columns: ride_id, rater_id, ratee_id, rater_role ENUM(passenger|driver), stars TINYINT (1–5), comment (≤500), created_at.
- **FKs** ride_id → rides; rater_id → users; ratee_id → users.
- Validity: ride completed; rater is the ride's passenger (rater_role=passenger, ratee = assigned driver's user) or the assigned driver (rater_role=driver, ratee = ride's passenger); enforced in `Rating` model + DB unique.

#### `complaints`
- **PK** `complaint_id`; **INDEX** `(status, created_at)`, `complainant_id`, `priority`.
- Columns: complainant_id, against_user_id (nullable), ride_id (nullable), category, subject, description, priority ENUM(low|normal|high), status ENUM(open|under_review|resolved|rejected|closed), resolution_notes, handled_by, resolved_at, timestamps.
- **FKs** complainant_id/against_user_id/handled_by → users; ride_id → rides. Never deleted.

#### `alternative_transport`
- **PK** `alt_id`; **INDEX** `type`, `is_active`, `(start_location, end_location)`.
- Columns: type ENUM(bus|metro|microbus|shared_van|other), provider_name, start_location, end_location, route_description, estimated_duration_min, estimated_cost, currency, frequency_note, operating_hours, notes, data_source ENUM(sample|manual), is_active, created_by.
- **FK** created_by → users. Hard delete allowed only because nothing references this table (reference data), confirmed in UI; otherwise deactivate.

#### `settings` — platform configuration (new in v2)
- **PK** `setting_key` (VARCHAR); columns: setting_value, description, updated_by, updated_at.
- **FK** updated_by → users.
- Seed keys: `city_name` (demonstration city, placeholder "Demo City"), `currency_display` (EGP), `demo_mode` (1), `support_contact`.
- Read through a `Setting` model; **no city string is hardcoded in any view**.

### 8.3 Schema changes vs v1.0 and why

| Change | Reason |
|---|---|
| `rides.payment_method_id` removed; method stored only in `payments` | The user flagged redundant payment-method storage. A ride's method is a property of its (single) payment; 1:1 is enforced by `payments.ride_id` UNIQUE. |
| `payments.currency` and `payments.is_simulated` removed; `rides.currency` snapshot added; `payment_methods.kind` added | Money is snapshotted once on the ride; simulation type belongs to the method, eliminating duplicated states. |
| Generated-column unique indexes on `rides` and `fare_settings` | Enforce "one active ride per passenger/driver" and "one active tariff" at DB level in addition to transactions — closes the v1 gap where only app checks existed. |
| `settings` table added; `audit_logs` removed | City must be configurable (revision #2); audit log cut with scope (revision #1). |
| `fare_settings.default_distance_km` added | Defined fallback when free-text locations are used instead of landmarks. |
| All FKs explicitly RESTRICT; deletion-policy table added | Historical integrity (revision #3). |

### 8.4 Deletion policy

| Entity | Hard delete? | Mechanism |
|---|---|---|
| users | ❌ | `account_status = suspended`; login blocked |
| drivers | ❌ | `approval_status = suspended`; removed from matching |
| vehicles | ❌ if referenced; else allowed | `status = inactive` |
| rides, payments, ratings, complaints, history, declines | ❌ | Status fields only (`cancelled`, `refunded`, `rejected`, …) |
| fare_settings | ❌ | Superseded versions retained |
| payment_methods | ❌ | `is_active = 0` (seed-managed) |
| alternative_transport | ✅ only when unreferenced | Confirm modal on R48; otherwise deactivate |
| landmarks, settings | ❌ | Update/deactivate only |

### 8.5 Concurrency safety (explained for the exam)

1. **Application transaction (primary):** booking and accept run in a transaction; the ride row (`SELECT … FOR UPDATE`) and the driver row are locked before validation, so two concurrent accepts serialize — the second sees status ≠ pending and receives 409. Completion/cancel lock the ride, update status, release the driver, and settle payment atomically.
2. **DB backstop (secondary):** the generated-column unique indexes make it physically impossible to commit a second active ride for the same driver or a second non-terminal ride for the same passenger, even if application logic regressed.
3. **Portability:** XAMPP's MariaDB ≥ 10.4 and MySQL ≥ 5.7 support stored generated columns with unique indexes. If a specific installation rejects them, they can be removed and the transactional checks remain authoritative — this fallback is documented in the README (a deliberate, disclosed trade-off).

### 8.6 ERD (Mermaid — render at mermaid.live; the in-app Markdown preview does not execute Mermaid)

```mermaid
erDiagram
    USERS ||--o| DRIVERS : "has driver profile"
    USERS ||--o{ RIDES : "requests as passenger"
    DRIVERS ||--o{ RIDES : "serves"
    DRIVERS ||--o{ VEHICLES : "registers"
    VEHICLES ||--o{ RIDES : "used in"
    RIDES ||--|| PAYMENTS : "settled by"
    PAYMENT_METHODS ||--o{ PAYMENTS : "method of"
    RIDES ||--o{ RIDE_STATUS_HISTORY : "logs"
    RIDES ||--o{ RIDE_DECLINES : "declined in"
    RIDES ||--o{ RATINGS : "receives"
    USERS ||--o{ RATINGS : "rates / is rated"
    RIDES ||--o{ COMPLAINTS : "concerns"
    USERS ||--o{ COMPLAINTS : "files / handles"
    FARE_SETTINGS ||--o{ RIDES : "prices snapshot"
    USERS ||--o{ FARE_SETTINGS : "maintains"
    LANDMARKS ||--o{ RIDES : "endpoints reference"
    USERS ||--o{ ALTERNATIVE_TRANSPORT : "maintains"
    USERS ||--o{ SETTINGS : "updates"
    USERS ||--o{ RIDE_STATUS_HISTORY : "triggers"

    USERS {
        int user_id PK
        varchar full_name
        varchar email UK
        varchar phone UK
        varchar password_hash
        enum role
        enum account_status
    }
    DRIVERS {
        int driver_id PK
        int user_id FK_UK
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
        enum category
        varchar image_path
        enum status
    }
    PAYMENT_METHODS {
        int method_id PK
        varchar code UK
        varchar name
        enum kind
        tinyint is_active
        int sort_order
    }
    FARE_SETTINGS {
        int fare_setting_id PK
        varchar currency
        decimal base_fare
        decimal price_per_km
        decimal price_per_minute
        decimal booking_fee
        decimal service_fee_percent
        decimal min_fare
        decimal avg_speed_kmh
        decimal default_distance_km
        tinyint is_active
    }
    LANDMARKS {
        int landmark_id PK
        varchar name
        varchar area
        decimal latitude
        decimal longitude
        tinyint is_demo
    }
    RIDES {
        int ride_id PK
        int passenger_id FK
        int driver_id FK
        int vehicle_id FK
        int fare_setting_id FK
        varchar pickup_location
        varchar destination_location
        decimal estimated_distance_km
        decimal total_fare
        varchar currency
        enum status
        int active_driver_id UK_GEN
        int active_passenger_id UK_GEN
    }
    RIDE_STATUS_HISTORY {
        int history_id PK
        int ride_id FK
        enum from_status
        enum to_status
        int changed_by FK
    }
    RIDE_DECLINES {
        int decline_id PK
        int ride_id FK
        int driver_id FK
    }
    PAYMENTS {
        int payment_id PK
        int ride_id FK_UK
        int payment_method_id FK
        decimal amount
        enum status
        varchar transaction_reference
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
        enum status
        enum priority
        text resolution_notes
        int handled_by FK
    }
    ALTERNATIVE_TRANSPORT {
        int alt_id PK
        enum type
        varchar start_location
        varchar end_location
        int estimated_duration_min
        decimal estimated_cost
        enum data_source
        tinyint is_active
    }
    SETTINGS {
        varchar setting_key PK
        text setting_value
        int updated_by FK
    }
```

### 8.7 State machines (central transition map in PHP)

```
Ride:      pending ─accept→ accepted ─→ driver_arriving ─→ in_progress ─→ completed
             │ cancel(passenger/admin)      │ cancel(passenger/driver/admin)
             │                             │
           cancelled ◀─────────────────────┘        (completed = terminal)
Driver availability: offline ⇄ available ; available → on_trip → available (transactional)
Driver approval:     pending → approved ⇄ suspended
Complaint:           open → under_review → resolved|rejected → closed (notes required on resolve/reject)
Payment:             pending → simulated_paid|cancelled ; simulated_paid → refunded (admin-cancel rule)
```

---

## 9. MVC architecture

### 9.1 Request lifecycle

`.htaccess` → `public/index.php` (single entry) → bootstrap (errors, timezone, autoloader, config, secure session, CSRF prep) → `Request` → `Router` matches `routes/web.php` / `routes/api.php` → middleware chain (Auth → Role → CSRF) → controller (validate, call Models/Services, never format SQL/HTML inline) → `View` with layout (page) or JSON envelope (API) → uncaught exceptions to `ErrorHandler` (log + generic 500 page/JSON).

### 9.2 Core classes (`app/Core/`)

`App`, `Router`, `Request`, `Response`, `Controller`, `Model`, `Database` (**Singleton: private constructor, private static instance, `getInstance()` returning one shared PDO**, exception error mode, `EMULATE_PREPARES=false — used by every model**), `View` (`e()` escaping), `Session`, `Validator`, `Csrf`, `Uploader`, `ErrorHandler`. (13 files — `Validator` arrives with P2, `Uploader` with P4; no empty placeholder classes are shipped.)

### 9.3 Middleware / Services / Models / Controllers

- **Middleware (5):** `Auth`, `Guest`, `Role` (route-level role lists incl. `[operations, admin]` shared routes), `Csrf`, `LoginThrottle`.
- **Services (3):** `FareCalculator` (haversine × road factor or default distance; breakdown; ETA by stage), `DriverMatcher` (candidate query, transactional accept/reject, decline filtering), `RideWorkflow` (transition map, history append, payment settlement, driver release).
- **Models (14):** User, Driver, Vehicle, PaymentMethod, FareSetting, Landmark, Ride, RideStatusHistory, RideDecline, Payment, Rating, Complaint, AlternativeTransport, Setting. All SQL lives here (prepared statements only).
- **Controllers (11):** Home, Auth, Passenger, Driver, Operations (shared ops+admin monitoring/complaints), Admin, and `Api\`: FareApi, RideApi, DriverApi, AvailabilityApi, StatsApi, ComplaintApi. Web and API controllers share Models/Services, so logic exists once.

### 9.4 JSON envelope and status codes

`{ "success": bool, "data": object|null, "message": "…", "errors": {field: msg}|null }`
200 read/update · 201 created · 400 malformed · 401 unauthenticated · 403 unauthorized · 404 not found · 409 invalid state/conflict · 419 CSRF · 422 validation · 500 server error.

Frontend: `public/assets/js/core.js` provides `apiFetch()` (CSRF header, JSON parsing, spinner, toasts, session-expiry redirect); role scripts (`passenger.js`, `driver.js`, `operations.js`, `admin.js`, `public.js`) build on it. Empty results render explicit empty states; failures render inline alerts — no silent failures, no fake success. **Serializers obey §7: driver data is never emitted to passenger endpoints except for the assigned driver on that specific ride.**

---

## 10. Folder structure (v2)

```
GoTogether/
├── app/
│   ├── Core/                    App, Router, Request, Response, Controller, Model, Database,
│   │                            View, Session, Validator, Csrf, Uploader, ErrorHandler
│   ├── Controllers/             HomeController, AuthController, PassengerController,
│   │                            DriverController, OperationsController, AdminController
│   │   └── Api/                 FareApiController, RideApiController, DriverApiController,
│   │                            AvailabilityApiController, StatsApiController, ComplaintApiController
│   ├── Models/                  User, Driver, Vehicle, PaymentMethod, FareSetting, Landmark,
│   │                            Ride, RideStatusHistory, RideDecline, Payment, Rating,
│   │                            Complaint, AlternativeTransport, Setting
│   ├── Services/                FareCalculator, DriverMatcher, RideWorkflow
│   ├── Middleware/              AuthMiddleware, GuestMiddleware, RoleMiddleware,
│   │                            CsrfMiddleware, LoginThrottleMiddleware
│   └── Views/
│       ├── layouts/             app.php, auth.php, dashboard.php
│       ├── partials/            navbar, sidebar, flash, confirm-modal, pagination,
│       │                        status-badge, stat-card, empty-state, footer
│       ├── public/              home.php, alternatives.php
│       ├── auth/                login.php, register.php
│       ├── passenger/           dashboard.php, book.php, rides.php, ride-show.php
│       ├── driver/              dashboard.php, ride-show.php, vehicle.php, profile.php
│       ├── complaints/          index.php            (shared: passenger|driver)
│       ├── operations/          dashboard.php, rides.php, ride-show.php,
│       │                        complaints.php, complaint-show.php   (shared ops+admin pages)
│       ├── admin/               dashboard.php, users.php, user-form.php, drivers.php,
│       │                        vehicles.php, fare-settings.php, alternatives.php,
│       │                        alternative-form.php, settings.php
│       └── errors/              403, 404, 419, 500
├── config/
│   ├── app.php                  timezone, upload limits, pagination, session params
│   ├── database.php             credentials (git-ignored)
│   └── database.example.php     committed template
├── routes/                      web.php, api.php
├── database/                    schema.sql, seed.sql                    (Phase B, P1)
├── public/                      ← the ONLY served directory (vhost DocumentRoot)
│   ├── index.php                front controller
│   ├── .htaccess                rewrite → index.php
│   ├── assets/                  css/app.css; js/core.js + role scripts;
│   │                            images/; vendor/bootstrap/ (local Bootstrap 5.3)
│   └── uploads/                 .htaccess (engine off), avatars/, vehicles/
├── storage/logs/app.log         git-ignored (.gitkeep kept)
├── tests/                       run_smoke.php, concurrency_accept.php, checklist.md
├── docs/                        PHASE_A_PLANNING.md (v1), PHASE_A_PLANNING_v2.md, ERD.md, GRADING_MAP.md
├── .htaccess                    fallback shim (rewrite into public/, deny sensitive paths)
├── .gitignore                   config/database.php, uploads/*, logs/*
└── README.md                    (Phase D)
```

Removed vs v1: `AuditLog` model, audit/reports/ratings/payment-methods admin views, ops `drivers.php`, passenger `payments.php`/`profile.php`/complaint-create pages, driver `requests.php` + complaint views, `reports` views. Added: `Setting` model, `settings.php` admin view, shared `complaints/index.php`.

---

## 11. Page & route list (final — 62 routes)

Type: Page = HTML · JSON = AJAX. All POSTs require CSRF. Route IDs are fixed for Phase B.

### 11.1 Public & authentication (R1–R7)

| ID | Method | Path | Handler | Access |
|---|---|---|---|---|
| R1 | GET | `/` | HomeController@index | Public (city from settings) |
| R2 | GET | `/alternative-transport` | HomeController@alternatives | Public |
| R3 | GET | `/login` | AuthController@showLogin | Guest |
| R4 | POST | `/login` | AuthController@login | Guest |
| R5 | GET | `/register` | AuthController@showRegister | Guest |
| R6 | POST | `/register` | AuthController@register | Guest |
| R7 | POST | `/logout` | AuthController@logout | Auth |

### 11.2 Passenger (R8–R13) and shared complaints (R14–R15)

| ID | Method | Path | Handler | Access |
|---|---|---|---|---|
| R8 | GET | `/passenger/dashboard` | PassengerController@dashboard | passenger |
| R9 | GET | `/passenger/book` | PassengerController@book | passenger |
| R10 | GET | `/passenger/rides` | PassengerController@rides | passenger (own) |
| R11 | GET | `/passenger/rides/{id}` | PassengerController@showRide | passenger (own) — tracking + rate form when completed |
| R12 | POST | `/passenger/rides/{id}/cancel` | PassengerController@cancelRide | passenger (own, eligible) |
| R13 | POST | `/passenger/rides/{id}/rate` | PassengerController@rateDriver | passenger (own, completed) |
| R14 | GET | `/complaints` | ComplaintPageController@index | passenger, driver — own list + inline create form |
| R15 | POST | `/complaints` | ComplaintPageController@store | passenger, driver |

### 11.3 Driver (R16–R23)

| ID | Method | Path | Handler | Access |
|---|---|---|---|---|
| R16 | GET | `/driver/dashboard` | DriverController@dashboard | driver — availability widget, queue snapshot, ratings summary |
| R17 | GET | `/driver/rides/{id}` | DriverController@showRide | driver (assigned) — actions + rate form |
| R18 | POST | `/driver/rides/{id}/rate` | DriverController@ratePassenger | driver (assigned, completed) |
| R19 | GET | `/driver/vehicle` | DriverController@vehicle | driver — own vehicles |
| R20 | POST | `/driver/vehicle` | DriverController@saveVehicle | driver — create/update own |
| R21 | POST | `/driver/vehicle/image` | DriverController@uploadVehicleImage | driver — own vehicle |
| R22 | GET | `/driver/profile` | DriverController@profile | driver |
| R23 | POST | `/driver/profile` | DriverController@updateProfile | driver — incl. photo upload |

### 11.4 Operations (shared with Admin where the brief overlaps, R24–R29)

| ID | Method | Path | Handler | Access |
|---|---|---|---|---|
| R24 | GET | `/operations/dashboard` | OperationsController@dashboard | operations |
| R25 | GET | `/operations/rides` | OperationsController@rides | operations, admin |
| R26 | GET | `/operations/rides/{id}` | OperationsController@showRide | operations, admin |
| R27 | POST | `/operations/rides/{id}/cancel` | OperationsController@cancelRide | **admin only** — reason mandatory |
| R28 | GET | `/operations/complaints` | OperationsController@complaints | operations, admin |
| R29 | GET | `/operations/complaints/{id}` | OperationsController@showComplaint | operations, admin |

### 11.5 Administrator (R30–R50)

| ID | Method | Path | Handler |
|---|---|---|---|
| R30 | GET | `/admin/dashboard` | AdminController@dashboard |
| R31 | GET | `/admin/users` | AdminController@users |
| R32 | GET | `/admin/users/create` | AdminController@showCreateUser |
| R33 | POST | `/admin/users` | AdminController@storeUser |
| R34 | GET | `/admin/users/{id}/edit` | AdminController@editUser |
| R35 | POST | `/admin/users/{id}` | AdminController@updateUser |
| R36 | POST | `/admin/users/{id}/deactivate` | AdminController@deactivateUser |
| R37 | GET | `/admin/drivers` | AdminController@drivers |
| R38 | POST | `/admin/drivers/{id}/approval` | AdminController@setDriverApproval |
| R39 | GET | `/admin/vehicles` | AdminController@vehicles |
| R40 | POST | `/admin/vehicles/{id}` | AdminController@updateVehicle (data + status) |
| R41 | GET | `/admin/fare-settings` | AdminController@fareSettings |
| R42 | POST | `/admin/fare-settings` | AdminController@updateFareSettings (new version) |
| R43 | GET | `/admin/alternatives` | AdminController@alternatives |
| R44 | GET | `/admin/alternatives/create` | AdminController@showCreateAlternative |
| R45 | POST | `/admin/alternatives` | AdminController@storeAlternative |
| R46 | GET | `/admin/alternatives/{id}/edit` | AdminController@editAlternative |
| R47 | POST | `/admin/alternatives/{id}` | AdminController@updateAlternative |
| R48 | POST | `/admin/alternatives/{id}/delete` | AdminController@deleteAlternative (confirm; unreferenced only) |
| R49 | GET | `/admin/settings` | AdminController@settings |
| R50 | POST | `/admin/settings` | AdminController@updateSettings |

### 11.6 API / AJAX (A1–A12)

| ID | Method | Path | Handler | Access | Purpose |
|---|---|---|---|---|---|
| A1 | POST | `/api/fare/estimate` | FareApiController@estimate | Public | Fare + ETA preview (AJAX-07) |
| A2 | GET | `/api/availability/summary` | AvailabilityApiController@summary | Public / passenger / ops / admin | **Role-aware**: aggregates vs full list (AJAX-01, privacy §7) |
| A3 | POST | `/api/rides` | RideApiController@store | passenger | Async booking (AJAX-02) |
| A4 | GET | `/api/rides/{id}/track` | RideApiController@track | participant / ops / admin | Tracking poll (AJAX-03, TRACK-04) |
| A5 | GET | `/api/driver/requests` | DriverApiController@pendingQueue | driver | Queue refresh (AJAX-07) |
| A6 | POST | `/api/driver/availability` | DriverApiController@toggleAvailability | driver | Availability toggle (AJAX-04) |
| A7 | POST | `/api/driver/rides/{id}/accept` | DriverApiController@accept | driver | Atomic accept (MATCH-03) |
| A8 | POST | `/api/driver/rides/{id}/reject` | DriverApiController@reject | driver | Decline (MATCH-04) |
| A9 | POST | `/api/driver/rides/{id}/status` | DriverApiController@updateStatus | assigned driver | Status advance (AJAX-03) |
| A10 | GET | `/api/stats` | StatsApiController@index | operations, admin | Role-scoped dashboard statistics (AJAX-05) |
| A11 | GET | `/api/complaints/{id}` | ComplaintApiController@show | operations, admin | Complaint detail (AJAX-06) |
| A12 | POST | `/api/complaints/{id}/status` | ComplaintApiController@updateStatus | operations, admin | Complaint update (AJAX-06) |

Mandatory AJAX mapping check: available drivers → **A2** (privacy-safe, role-aware); async ride submission → **A3**; status update without reload → **A9 + A4**; async availability → **A6**; dashboard stats → **A10**; complaint load/update → **A11 + A12**. Extra: **A1, A5, A7, A8**. All 12 are real PHP JSON endpoints.

### 11.7 Route reductions vs v1.0

73 page + 13 API → **50 page + 12 API = 62** (24 fewer). Removed categories: audit logs, CSV export, payment-method CRUD, admin ratings, admin rides/complaints duplicates, ops drivers directory, landmarks admin CRUD (6 routes), passenger payments page, passenger profile page, driver requests page, standalone complaint-create pages (4), duplicate no-JS POST endpoints for AJAX-first actions (booking 1, status 1), vehicle status split (1), separate stats endpoints merged into role-scoped A10 (1).

---

## 12. Implementation plan (7 phases, each reviewed before the next)

**Rule:** at the end of every phase I present the working files with paths, responsibilities, dependencies, and how to test them, and I **stop for your review** before continuing. No placeholder code ships; a class is delivered when its first real use appears.

### P1 — Foundation, core, database
- **Objective:** a bootable skeleton proving MVC front controller, routing, Singleton PDO, schema and seed.
- **Files:** `config/app.php`, `config/database.example.php` (+ local `database.php`), `.gitignore`, root `.htaccess`, `public/.htaccess`, `public/index.php`, Core: `App`, `Router`, `Request`, `Response`, `Database`, `Model`, `Controller`, `View`, `Session`, `Csrf`, `ErrorHandler`; `database/schema.sql` (14 tables), `database/seed.sql` (4 role accounts with hashed passwords, demo-city settings, `is_demo` landmarks, fare settings, payment methods, alternatives, realistic rides/payments/ratings/complaints so dashboards are alive); `tests/run_smoke.php` (first assertions).
- **Verification checklist:** schema+seed import twice cleanly from phpMyAdmin; FK/unique violations rejected; Singleton proof (two models, one PDO instance); 404/500 behavior with logged error and generic output; direct HTTP access to `app/`, `config/`, `database/`, `routes/`, `storage/`, `tests/` returns 403 in the fallback layout; session cookies show hardened flags.
- **Review stop.**

### P2 — Authentication, roles & UI shell
- **Objective:** working auth with four protected dashboards and the full role gate matrix.
- **Files:** `AuthController`, `User` model, `Validator`, middleware (`Auth`, `Guest`, `Role`, `Csrf`, `LoginThrottle`), layouts + partials + `app.css`, auth views, four dashboards with real role-scoped counters, error views 403/419, route tables wired for R1–R50 with role lists.
- **Checklist:** registration valid/invalid/duplicate; login valid/wrong/suspended/throttled; redirect-back; logout POST+CSRF; each role probes all other role URLs → 403; guest probe of protected pages → login; dashboard content differs per role.
- **Review stop.**

### P3 — Booking, fare estimate & payment records
- **Objective:** passenger can book with a live estimate; ride + payment + history created atomically.
- **Files:** `FareCalculator`, `Landmark`/`FareSetting`/`PaymentMethod` models, `Ride`/`Payment`/`RideStatusHistory` models, `PassengerController` (dashboard/book/rides/show/cancel), `FareApiController`, `RideApiController@store`, book/rides/ride-show views, `passenger.js` + `public.js`, A1/A3 live.
- **Checklist:** fare math assertions (min-fare floor, service %, landmark vs default distance fallback); 422 matrix on booking; inactive method rejected; one-active-ride rule (double submit → second blocked by generated unique + app); payment row 1:1 with pending status and reference; cancel rules and history row; snapshot immutability after admin changes tariff (test in P6 but simulated here via new fare version).
- **Review stop.**

### P4 — Driver module, matching, trip workflow, tracking, uploads
- **Objective:** the platform's core loop works end-to-end with race-safe matching.
- **Files:** `DriverMatcher`, `RideWorkflow`, `Uploader`, `RideDecline`/`Driver`/`Vehicle` models, `DriverController` (dashboard/vehicle/profile/uploads), `DriverApiController` (A5–A9), `AvailabilityApiController` (A2, role-aware), `RideApiController@track` (A4), driver views, `driver.js`, upload directories + `uploads/.htaccess`.
- **Checklist:** two parallel accepts → exactly one winner (`tests/concurrency_accept.php`); reject hides ride for that driver only; decline excluded from queue; invalid transitions → 409 and history untouched; completion settles payment, releases driver, unlocks rate; tracking poll updates and stops at terminal; **privacy:** passenger pre-acceptance payload contains no driver fields; post-acceptance contains only assigned driver/vehicle (no phone/email); uploads: valid JPG/PNG/WebP accepted; >2 MB rejected; renamed `.php` rejected; `uploads/x.php` HTTP → 403; old image unlinked on replace.
- **Review stop.**

### P5 — Ratings, complaints & public alternatives
- **Objective:** trust & support features working; project-identity alternatives visible.
- **Files:** `Rating`, `Complaint`, `AlternativeTransport` models; rating handlers (R13, R18); shared complaints page/controller (R14–R15); operations complaints pages (R28–R29) + `ComplaintApiController` (A11–A12); public alternatives page (R2); `operations.js`, shared `complaints/index.php`.
- **Checklist:** rating rules (completed only, participants only, duplicate blocked by DB + app, aggregates update transactionally, non-participant rejected); complaint lifecycle with notes required on resolve/reject; AJAX detail + status update with loading/empty/error states and no reload; alternatives page badges "Sample data — not live", filters work, inactive hidden.
- **Review stop.**

### P6 — Monitoring, admin management & statistics
- **Objective:** Operations and Admin fully operational; every CRUD demonstrable.
- **Files:** `OperationsController` (dashboard + rides monitoring R24–R27), `AdminController` (R30–R50), `StatsApiController` (A10), `Setting` model, admin views (9), `admin.js`.
- **Checklist:** each CRUD exercised: users (create/edit/deactivate; no hard delete), drivers approve/suspend affects matching pool, vehicles edit/deactivate, objections none, fare versioning leaves old rides unchanged, alternatives create/edit/delete-with-confirmation, settings change updates site-wide city label; force-cancel requires reason, refunds paid payments, releases driver, writes history; A10 stats equal equivalent SQL counts; shared `/operations` accessible to admin, `R27` denied to operations; pagination/filters correct.
- **Review stop.**

### P7 — Hardening, integration & full test execution
- **Objective:** security passes, complete consistency, executed evidence.
- **Files:** security edits across the app (headers, session, validation coverage, escaping audit, deny rules), `tests/run_smoke.php` complete, `tests/concurrency_accept.php`, `tests/checklist.md` with **executed** results, integration fixes.
- **Checklist:** the 18-case matrix from the brief, executed; attack probes (SQLi, stored XSS, CSRF replay, IDOR across roles, disguised upload, PHP execution in uploads, error masking, credential grep); route/model/view/field-name consistency audit; responsive smoke at 360/768/1440 px; all A1–A12 return the envelope with correct codes.
- **Review stop →** then **Phase C** (integration sign-off) and **Phase D** (README, grading map, demo script, delivery pack) as separate reviewed deliverables.

**Evidence policy:** everything executable in my sandbox (PHP CLI, MariaDB, curl, concurrency test) will be genuinely executed. Windows/Apache-specific behaviors I cannot run here (vhost serving, `.htaccess` under XAMPP's Apache) will be provided as **manual verification steps with expected results**, explicitly marked as not executed by me. No test is ever reported as passed without a real run.

---

## 13. Academic evaluation mapping (all eight criteria preserved)

| Criterion (marks) | Implementation files | How it works | How to test | Exam demonstration (slot) |
|---|---|---|---|---|
| **Authentication (2)** | `AuthController`, `User` model, `Core/Session`, `Core/Csrf`, `Core/Validator`, `Middleware/LoginThrottleMiddleware`, `Views/auth/*` | `password_hash`/`password_verify`; unique email+phone; session ID regenerated on login; POST-only logout with CSRF; throttle 5/10 min | Register new account; try duplicate email; wrong password → generic error; register→login→logout; check cookie flags and rotated session ID | Register + login + logout live; show hash in phpMyAdmin (2 min) |
| **Authorization & Role Management (2)** | `Middleware/Auth|Role|Csrf`, route role lists in `routes/web.php`, ownership checks in controllers, `errors/403.php`, admin actions R27/R36/R38/R40 | Every route declares roles; session is the only identity source; shared `/operations` pages gate actions individually; ownership queries include `WHERE passenger_id = session` | Log in as each role and open every other role's URLs; curl A9 with a passenger cookie → 403; passenger opens another passenger's ride → 404/403 | Passenger tries `/admin/dashboard` → 403; driver confirms R27 button absent and URL blocked (2 min) |
| **MVC Design Pattern (2)** | Entire `app/Core`, `Controllers` (+`Api/`), `Models`, `Services`, `Views`, `routes/*`, `public/index.php` | One front controller; router maps route IDs to controller actions; controllers validate + delegate; models own SQL; views present only | Trace one request live: `/passenger/book` → router → controller → `FareSetting`/`Landmark` models → view; show no SQL in controllers, no HTML in models | Walk the folder tree and one request path; rename a view to prove separation (2.5 min) |
| **Singleton Design Pattern (2)** | `app/Core/Database.php` used by `Core/Model` constructor | Private constructor, private static instance, `getInstance()`; single shared PDO for every query in every model | `tests/run_smoke.php` asserts `Database::getInstance() === Database::getInstance()` and that two models share one connection; show `new Database()` fails | Show the class; run the singleton assertion; explain why one connection (1.5 min) |
| **CRUD Operations (4)** | Users R31–R36; Vehicles R19–R21, R39–R40; Rides R9/R11/R12 + A3/A9; Complaints R14–R15, R28–R29 + A11–A12; Fare settings R41–R42; Alternatives R43–R48 | Full create/read/update(/soft-delete) per domain with validation, ownership, and confirmation modals; history preserved via status columns | For each domain: create a record, see it listed, edit it, apply allowed deletion (or confirm blocked hard-delete) | Create alternative + edit fare version + deactivate a user; show ride cancellation preserving history (3 min) |
| **Upload Files (1)** | `Core/Uploader`, R21 (vehicle image), R23 (driver photo), `uploads/.htaccess`, display in driver/vehicle/passenger/admin views | Extension allow-list + `finfo` MIME + `getimagesize` + ≤2 MB; random names; old file unlinked after success; execution disabled | Upload valid PNG; upload 3 MB file → rejected; rename PHP file to `.jpg` → MIME rejected; request uploaded path with `.php` → 403; image visible on ride page post-accept | Upload driver photo live; show the three rejected attempts (1 min) |
| **Ajax Request (4)** | `public/assets/js/core.js` + role scripts; A1–A12 controllers `Api/*` | Fetch calls to real PHP endpoints returning the envelope; server validates every request; loading/empty/error states; no reload for booking, status, availability, stats, complaints | Book a ride without reload (A3); toggle availability and watch badge (A6); accept and see passenger side update via A4 poll; open complaint via A11 and resolve via A12; refresh admin stats (A10) | Run AJAX-01→06 in sequence; show DevTools network tab as JSON evidence (3 min) |
| **User Interface (3)** | All layouts, partials, role views; `app.css`; local Bootstrap 5.3 bundle | Consistent design system: navy mobility theme, status badges, cards, timeline, toasts, empty states; responsive sidebars/tables; accessible labels | Resize viewport; keyboard-only booking; status colors consistent across roles | Show four dashboards side by side and the tracking timeline (1 min) |

Total = 20 marks mapped. Phase D will expand this table with exact line-level pointers in `docs/GRADING_MAP.md`.

---

## 14. Deployment security

### 14.1 Recommended: Apache Virtual Host (primary method)

Steps documented in the README:
1. Enable `mod_rewrite` and `vhosts` in XAMPP (`httpd.conf`: uncomment `LoadModule rewrite_module`, include `extra/httpd-vhosts.conf`).
2. Add hosts entry: `127.0.0.1  gotogether.local`.
3. Virtual host block (documentation snippet, not application code):
   - `DocumentRoot "C:/xampp/htdocs/GoTogether/public"`
   - `<Directory "C:/xampp/htdocs/GoTogether/public">` with `Options -Indexes`, `AllowOverride All`, `Require all granted`
   - note that nothing outside `public/` is reachable — the web root **is** the protection boundary.
4. Restart Apache; open `http://gotogether.local/`.

### 14.2 Fallback: standard XAMPP `htdocs` deployment (documented carefully)

Project at `C:/xampp/htdocs/gotogether` with a **root `.htaccess`** that:
1. First rule set: deny (`[F]`, 403) requests whose path starts with `app/`, `config/`, `database/`, `routes/`, `storage/`, `tests/`, `docs/`, or ends with `.sql`, `.md`, `.log`, `.example.php`, `.htaccess`.
2. Second rule set: rewrite everything else into `public/` (front controller).
3. `public/uploads/.htaccess` additionally disables PHP execution (`engine off` + handler removal).
4. Caveats documented: requires `AllowOverride All` (XAMPP default) and `mod_rewrite`; the vhost layout remains recommended because it protects by filesystem position rather than by rule correctness.

### 14.3 Verification matrix (must pass in both layouts)

| Request | Expected |
|---|---|
| `GET /app/Core/Database.php` | 403 (fallback) / 404 (vhost — outside root) |
| `GET /config/database.php` | 403 / 404 |
| `GET /database/schema.sql` | 403 / 404 |
| `GET /database/seed.sql` | 403 / 404 |
| `GET /storage/logs/app.log` | 403 / 404 |
| `GET /tests/checklist.md` | 403 / 404 |
| `GET /docs/PHASE_A_PLANNING_v2.md` | 403 / 404 |
| `GET /uploads/anything.php` (placed deliberately) | 403 (execution disabled) |
| Directory listing on any folder | denied (`-Indexes`) |
| Error page with `display_errors=On` forced | generic message only; details in log |
| Repo inspection | no credentials in tracked files (`database.php` ignored) |

---

## 15. Testing approach

- `tests/run_smoke.php` — CLI assertions against the local DB: Singleton identity, password hashing round-trip, fare formula cases, one-active-ride guards, transition map validity, rating duplicate block, complaint status rules, CSV-free stats queries matching API output.
- `tests/concurrency_accept.php` — launches two parallel accepts against one pending ride; asserts one 201/200 and one 409, and exactly one history winner.
- `tests/checklist.md` — the 18-case matrix from the brief plus privacy and security cases; each row: steps, expected result, **executed status and evidence** (or explicit "manual — Windows/Apache" label).
- The full test matrix is expanded in Phase C/D alongside integration sign-off; manual browser steps for XAMPP-only behavior stay clearly labeled.

---

## 16. Remaining assumptions requiring your confirmation

1. **Demonstration city name** — seed default is neutral ("Demo City") with generic, clearly fictional `is_demo` landmarks (University Gate, Central Station, City Mall, Stadium, Hospital). If you provide a city (and optionally landmark names/coordinates), I will seed those instead. Currency default remains `EGP` unless you say otherwise.
2. **UI language** — English only. Confirm if Arabic is desired (would affect layout direction and all views).
3. **Matching model** — broadcast pending queue with first-accept-wins (transactional), not an automatic nearest-driver dispatch.
4. **Shared `/operations` pages** for Operations **and** Admin (ride monitoring, complaints) with per-action gating (force-cancel = admin only), instead of duplicated admin pages.
5. **DB-level race backstops** — stored generated-column unique indexes on `rides` and `fare_settings` (MySQL 5.7+/MariaDB 10.2+), in addition to transactions; documented fallback if an installation rejects them.
6. **Contact privacy** — passengers never see driver phone/email (even after acceptance); drivers never see passenger contact details; Operations/Admin retain it for complaint handling.
7. **No email/SMS** — password reset is admin-assisted (admin sets a temporary password). Registration activates instantly.
8. **Demo accounts** — one per role (e.g., `passenger@demo.local`, `driver@demo.local`, `ops@demo.local`, `admin@demo.local`, password pattern documented in README only). Confirm or rename.
9. **Vhost name** — `gotogether.local` (configurable in README instructions).

If any assumption is not acceptable, say so and I will revise before Phase B. Silence is not treated as approval — Phase B starts only on your explicit approval of this v2.0.

---

## 17. Approval checkpoint

On your approval, implementation begins **exactly at P1** and proceeds phase by phase, each ending with a review stop. The route IDs (R1–R50, A1–A12), table/column names, and folder paths fixed in this document will not be silently renamed; any necessary deviation will be flagged and explained before it is applied.

No PHP, SQL, HTML, CSS, or JavaScript has been generated in this revision.

Phase A complete. Waiting for your approval before starting Phase B.
