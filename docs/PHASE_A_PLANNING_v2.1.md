# GoTogether — Phase A: Planning & Architecture (Revision v2.1)

**Project:** GoTogether — Ride Booking & Local Mobility Platform
**Module:** SW302 Web Engineering — individual practical project
**Status:** Phase A revision **v2.1** for approval. **No PHP, SQL, HTML, CSS, or JavaScript has been written.**
**Supersedes:** `docs/PHASE_A_PLANNING_v2.md` (v2.0) → which superseded `docs/PHASE_A_PLANNING.md` (v1.0)
**Stack (unchanged):** Native PHP 8.1+ · MySQL/MariaDB · Bootstrap 5 · Fetch API · custom MVC · PDO Singleton · Windows + XAMPP

---

## 1. Summary of changes — v2.0 → v2.1

This revision makes only the corrections requested in the v2.0 review. Route IDs, table names, and folder paths otherwise remain fixed.

| # | Correction requested | What changed in v2.1 |
|---|---|---|
| 1 | **Official project geography** | Default demonstration city is now **Badr City, Cairo, Egypt**; currency **EGP**; timezone **Africa/Cairo**. `settings` seed keys updated (`city_name = 'Badr City'`, `city_region = 'Cairo, Egypt'`, `currency_display = 'EGP'`). New §3.4 **seed-data plan** with Badr-City-context demonstration locations and routes — **all locations, coordinates, operators, and schedules are explicitly fictional placeholders**, labeled `is_demo` / `data_source = sample` and badged in the UI. The city remains fully configurable through the settings table (R49–R50). |
| 2 | **Ride cancellation rules** | New **§5 "Ride cancellation policy — single transition & permission matrix"**: one matrix of passenger / assigned driver / operations / administrator × every ride status; one effects table (driver availability, payment status, cancellation reason, ride history) for every allowed cancellation; completed rides are **never** cancellable; a single service implementation (`RideWorkflow::cancel`) behind three authorized entry points (R12, A9, R27). Cancellation rules are now consistently referenced by the functional requirements (§4), state machine (§9.7), database logic (§9.4–§9.5), routes (§12), permissions matrix (§7), privacy (§8), implementation plan (§13), and testing (§16). Two consistency cleanups follow from the matrix: `payments.status` simplified to the **reachable** values `pending | simulated_paid | cancelled` (`refunded`/`failed` were unreachable and are removed), and `fare_settings.cancellation_fee` removed (no cancellation fees are charged). |
| 3 | **Architecture consistency** | Accidental text **"objections none" removed** from the P6 checklist. `ComplaintPageController` is now in the controller inventory and folder structure (13 controllers total: 7 web + 6 API). New **§13.2 component inventory & phase-delivery map** proving every route handler, model, service, middleware class, and view is owned by an inventoried component and a phase. Route-registration rule clarified (a route is registered only when its handler exists; unregistered URLs return 404, never a fatal error). `RideWorkflow` is now correctly scheduled in P3 (cancellation + history), extended in P4. |
| 4 | **Final validation** | All eight SW302 criteria and their 20 marks preserved (§14). Stack unchanged. ERD structurally unchanged apart from the payment-status enum values; schema, routes (still **62**), permissions, and the seven implementation phases cross-checked (§13.2, §17). No route was added: driver cancellation is an authorized branch of A9, keeping the route table stable. |

---

## 2. Controlled scope (unchanged from v2.0)

### 2.1 Core scope (kept — directly graded)

| Priority | Module | Requirement IDs | Why it stays |
|---|---|---|---|
| 1 | Authentication | AUTH-01…07 | Criterion 1 (2 marks) |
| 2 | Roles & access control | RBAC-01…05 | Criterion 2 (2 marks) |
| 3 | Ride booking, fare estimation & driver matching | BOOK, FARE, MATCH | Core platform behaviour; AJAX + transactions evidence |
| 4 | Trip status management & simulated tracking | TRIP, TRACK | Brief modules 3–4 |
| 5 | Ride cancellation | CANCEL (§5) | Consistency requirement; workflow evidence |
| 6 | Simulated payments | PAY-01…04 | Brief module 6 |
| 7 | Ratings & reviews | RATE-01…04 | Brief module 7 |
| 8 | Complaints | COMP-01…04 | Brief module 8; CRUD evidence |
| 9 | Alternative transportation | ALT-01…03 | Project identity; CRUD evidence |
| 10 | Admin management (users, drivers, vehicles, fares, alternatives, settings, statistics) | ADMIN-01…09 | Brief admin list; CRUD evidence |
| Cross-cutting | File uploads, AJAX, CRUD, MVC, Singleton, UI | UPLOAD, AJAX | Grading criteria 3–8 |

### 2.2 Deliberately excluded (unchanged from v2.0)

Audit log, CSV export, admin payment-method CRUD, admin ratings overview, duplicate admin monitoring pages (Admin reuses the shared `/operations` pages with per-action gating), operations driver directory, landmarks admin CRUD, standalone passenger payments/profile pages, separate driver-requests page, standalone complaint-create pages, and duplicate no-JS endpoints for AJAX-first actions. None of the eight grading criteria depends on any excluded item.

---

## 3. System requirements

### 3.1 Software (unchanged)

| Component | Minimum | Target (exam environment) |
|---|---|---|
| XAMPP | 8.1.x | **8.2.x** (PHP 8.2, Apache 2.4, MariaDB, phpMyAdmin) |
| PHP | 8.1 | 8.2.x, native, no Composer |
| Database | MySQL 5.7 / MariaDB 10.2+ | XAMPP-bundled MariaDB (InnoDB, transactions, generated columns) |
| Web server | Apache 2.4 + `mod_rewrite` | Default XAMPP Apache |
| DB tool / Editor / OS | phpMyAdmin · VS Code · Windows 10/11 | Same |

Required PHP extensions (enabled by default in XAMPP): `pdo_mysql`, `fileinfo`, `mbstring`, `json`, `session`, `openssl`. No `gd`/`imagick`, no Composer, no Node, no build step.

### 3.2 Runtime configuration & official project geography (corrected in v2.1)

| Item | Value | Where it lives | Changeable at runtime? |
|---|---|---|---|
| Demonstration city | **Badr City** | `settings.city_name` (seed value) | ✅ Admin R49–R50 |
| City region | **Cairo, Egypt** | `settings.city_region` (seed value) | ✅ Admin R49–R50 |
| Currency | **EGP** | `fare_settings.currency` + `settings.currency_display` | ✅ Admin R41–R42 / R49–R50 |
| Timezone | **Africa/Cairo** | `config/app.php` | ❌ config file (documented) |
| Demo-mode notice | Enabled | `settings.demo_mode` | ✅ Admin R49–R50 |

No city name, currency, or timezone string is hardcoded in any view or controller: every page that mentions the city reads `settings.city_name`. The runtime remains fully offline (local Bootstrap bundle; no maps, GPS, payment, SMS, or email APIs).

### 3.3 Deployment model

1. **Recommended (primary):** Apache Virtual Host with `DocumentRoot "…/GoTogether/public"` (§15.1).
2. **Fallback:** standard XAMPP `htdocs` deployment with a root `.htaccess` rewrite shim and explicit deny rules (§15.2).

### 3.4 Seed-data plan — Badr City demonstration dataset (new in v2.1)

**Labelling rule (applies to every seeded row):** no real landmark, coordinate, transport operator, or service schedule is claimed. All such data is fictional demonstration data, flagged in the database (`landmarks.is_demo = 1`, `alternative_transport.data_source = 'sample'`) and badged in the UI ("Demonstration data — fictional", "Sample data — not live"). Any resemblance to real places or companies is coincidental.

**Planned landmark rows** (6, `is_demo = 1`) — fictional demonstration points placed in the Badr City context:

| # | Seed name (fictional) | Area label |
|---|---|---|
| 1 | Demo Point A — Residential Zone | Badr City (demo) |
| 2 | Demo Point B — Market Area | Badr City (demo) |
| 3 | Demo Point C — University Area | Badr City (demo) |
| 4 | Demo Point D — Industrial Zone | Badr City (demo) |
| 5 | Demo Point E — Transport Terminal Area | Badr City (demo) |
| 6 | Demo Point F — Sports Club Area | Badr City (demo) |

**Coordinates:** `schema`/`seed` header comment will state: *"PLACEHOLDER coordinates — fictional grid values used only by the distance simulation; they are not surveyed positions of real locations."* The FareCalculator treats them purely as simulation inputs (§4.3 FARE-04).

**Planned alternative-transport rows** (5, `data_source = 'sample'`) — fictional operators and sample schedules:

| Demo route | Type | From → To | Duration / cost (sample) | Schedule (sample) |
|---|---|---|---|---|
| Demo Shuttle Line 1 | bus | Demo Point A → Demo Point E | 25 min / 15 EGP | Every 20 min, 06:00–22:00 *(fictional)* |
| Demo City Bus Route A | bus | Demo Point B → Demo Point D | 40 min / 10 EGP | Every 30 min, 05:30–23:00 *(fictional)* |
| Demo Microbus Route B | microbus | Demo Point C → Demo Point E | 20 min / 12 EGP | Every 10 min, 07:00–21:00 *(fictional)* |
| Demo Rail Shuttle | metro | Demo Point D → Demo Point A | 30 min / 20 EGP | Every 15 min, 06:00–23:00 *(fictional)* |
| Demo Shared Van 1 | shared_van | Demo Point F → Demo Point B | 15 min / 18 EGP | On demand, 08:00–20:00 *(fictional)* |

Operators are named "Demo Transit Co. (fictional)" and "Sample Mobility Ltd. (fictional)" — never real companies.

**Other seeded demonstration data:** fare settings version 1 (currency EGP, plausible round values), payment methods (Cash `cash`, Simulated Card `simulated_card`), one demo account per role (`passenger@demo.local`, `driver@demo.local`, `ops@demo.local`, `admin@demo.local`, hashed passwords documented in README only), three approved demo drivers with vehicles ("Demo Driver 1–3"), and a realistic spread of rides between demo points across all statuses — including **one cancelled ride per cancellation path C1/C3/C4/C9** (see §5.3) so the cancellation matrix is visible in seeded history — plus payments, ratings, and complaints so every dashboard is alive from first login.

---

## 4. Functional requirements

Only requirements touched by v2.1 are rewritten in full; all others are carried over unchanged from v2.0.

### 4.1 Authentication (AUTH) — unchanged

AUTH-01 passenger self-registration with server-side validation · AUTH-02 duplicate email/phone rejected (DB unique backstop) · AUTH-03 `password_hash`/`password_verify`, plaintext never stored · AUTH-04 session-ID regeneration on login, generic credential errors, throttle 5/10 min · AUTH-05 suspended accounts blocked · AUTH-06 POST-only CSRF-protected logout · AUTH-07 redirect-back after login.

### 4.2 Roles & authorization (RBAC) — unchanged

RBAC-01 four roles, four dashboards · RBAC-02 server-side Auth+Role middleware on every non-public route · RBAC-03 403 page/JSON · RBAC-04 ownership checks (own rides/complaints; own vehicles; assigned rides; shared `/operations` for operations+admin with per-action gates) · RBAC-05 identity only from session.

### 4.3 Booking & fare (BOOK, FARE)

| ID | Requirement |
|---|---|
| BOOK-01 | Pickup + destination as free text or demo-landmark pair; pickup ≠ destination validated. |
| BOOK-02 | Active payment method required (server-validated). |
| BOOK-03 | Live fare + ETA estimate via AJAX (A1) before submission. |
| BOOK-04 | Async submission (A3): ride id, `pending` status, fare breakdown; one active ride per passenger (app transaction + DB index). |
| **BOOK-05** *(rewritten v2.1)* | **Cancellation is governed exclusively by the §5 matrix:** the passenger may cancel **own** rides in `pending`, `accepted`, or `driver_arriving` (reason mandatory, R12); `in_progress` is **admin-force-cancel only** (R27); **completed rides can never be cancelled by anyone**. Ride/payment/history effects per §5.3. |
| FARE-01 | `total = max(min_fare, base_fare + distance × price_per_km + duration × price_per_minute + booking_fee + service_fee_percent × subtotal)`; components stored separately. |
| FARE-02 | Admin edits create a new active fare-settings version (old deactivated; DB generated-column unique guarantees one active row). |
| FARE-03 | Each ride stores an immutable fare/currency snapshot; later tariff changes never rewrite history. |
| FARE-04 | Distance = haversine over demo-point coordinates × documented road factor; fallback `fare_settings.default_distance_km`; all pre-trip amounts labeled **estimates** with breakdown. |

### 4.4 Driver matching & privacy (MATCH)

MATCH-01 eligible pool server-side (approved + available) · MATCH-02 broadcast pending queue, first-accept-wins (documented simplification) · MATCH-03 atomic accept (transaction + row locks; DB unique backstop) · MATCH-04 decline records `ride_declines` for that driver only (decline is **not** cancellation — see §5.1) · MATCH-05 no-driver case surfaced with alternatives, no fake assignment · MATCH-06 passengers/guests never receive driver lists or identities (§8).

### 4.5 Trip workflow & simulated tracking (TRIP, TRACK)

| ID | Requirement |
|---|---|
| TRIP-01 | Statuses: `pending → accepted → driver_arriving → in_progress → completed`, plus `cancelled`; central transition map; invalid → 409. |
| **TRIP-02** *(clarified v2.1)* | Only the assigned driver advances status forward (A9). The passenger's only state-changing action is cancellation (R12) per §5. Operations are read-only on rides. Admin's only ride-state action is force-cancel (R27). |
| TRIP-03 | Every transition and every cancellation appends `ride_status_history` (from, to, actor, note, time) → timeline. |
| TRIP-04 | Completion settles the simulated payment, releases the driver, stamps `completed_at`, unlocks ratings — one transaction. |
| **TRIP-05** *(rewritten v2.1)* | **Cancellation follows §5 exactly:** a single service path (`RideWorkflow::cancel`) executes every allowed cancellation inside one transaction — ride status + reason + actor, history row, driver release (when assigned), and payment cancellation — and rejects forbidden cells (403/409) and completed rides (409) with clear messages. |
| TRACK-01…04 | Tracking page, ~10 s AJAX polling, persistent "Simulated tracking — no live GPS" badge, participant-only access. (Unchanged.) |

### 4.6 Simulated payments (PAY)

| ID | Requirement |
|---|---|
| PAY-01 | Methods seeded (Cash `cash`, Simulated Card `simulated_card`); only active methods selectable. |
| PAY-02 | Booking creates one `payments` row (unique `ride_id`), status `pending`, amount = fare snapshot total, generated reference `SIM-<date>-<seq>`. |
| **PAY-03** *(clarified v2.1)* | Payment lifecycle has exactly three reachable states: `pending → simulated_paid` **at ride completion only**; `pending → cancelled` **on any §5 cancellation**. The word **SIMULATED** appears in every payment view; no card fields exist anywhere. |
| **PAY-04** *(clarified v2.1)* | Because rides only settle at completion and completed rides are never cancellable, **no cancellation ever follows a settled payment**; therefore `refunded`/`failed` were unreachable and were removed from the enum (v2.1). No cancellation fees are charged (`cancellation_fee` removed v2.1). |

### 4.7 Ratings (RATE) — unchanged

RATE-01 passenger rates driver after completion (R11 form) · RATE-02 driver rates passenger (R17 form) · RATE-03 duplicate blocked by UNIQUE(`ride_id`, `rater_role`) + app check; participants only; completed only · RATE-04 ratee must be the counterpart; driver aggregates updated transactionally.

### 4.8 Complaints (COMP) — unchanged

COMP-01 shared page for passenger/driver (R14–R15, inline form, own rides only) · COMP-02 own complaints + resolution notes visible · COMP-03 ops/admin queue (R28) + detail (R29) + AJAX load/update (A11/A12) with loading/empty/error states · COMP-04 lifecycle `open → under_review → resolved|rejected → closed`, notes required on resolve/reject; never deleted.

### 4.9 Alternative transportation (ALT) — updated labels

ALT-01 admin CRUD R43–R48 (unchanged) · **ALT-02** public page R2: searchable, active-only, every entry badged **"Sample data — not live"** with fictional operator names (§3.4) · ALT-03 alternatives surfaced to waiting passengers (MATCH-05).

### 4.10 Administration (ADMIN) — unchanged

ADMIN-01 users R31–R36 (no hard delete) · ADMIN-02 drivers R37–R38 · ADMIN-03 vehicles R39–R40 (soft delete) · ADMIN-04 ride monitoring R25–R27 (force-cancel admin-only, §5) · ADMIN-05 fare settings R41–R42 · ADMIN-06 alternatives R43–R48 · ADMIN-07 complaints oversight R28–R29 + A11–A12 · **ADMIN-08 settings R49–R50** (city name/region, currency display, demo notice) · ADMIN-09 dashboard statistics R30 + A10.

### 4.11 File uploads (UPLOAD) — unchanged

UPLOAD-01 driver photo · UPLOAD-02 vehicle image · UPLOAD-03 safe replacement, random names · UPLOAD-04 displayed appropriately (post-acceptance for passengers) · UPLOAD-05 ownership + execution-disabled uploads folder.

### 4.12 AJAX endpoints (AJAX) — unchanged set

A2 role-aware availability (AJAX-01) · A3 async booking (AJAX-02) · A9 status update **and driver cancellation** + A4 tracking poll (AJAX-03) · A6 availability toggle (AJAX-04) · A10 stats (AJAX-05) · A11/A12 complaints load/update (AJAX-06) · extra: A1, A5, A7, A8 (AJAX-07). All return the §10.4 envelope; server validates everything; CSRF header on state-changing calls.

---

## 5. Ride cancellation policy — single transition & permission matrix (new in v2.1)

This section is the **single source of truth** for cancellation. Requirements, state diagram, database logic, endpoints, permissions, UI, and tests all reference it.

### 5.1 Actors and definitions

- **Passenger** — the user in `rides.passenger_id`.
- **Assigned driver** — the user behind `rides.driver_id` (exists only after acceptance).
- **Operations** — role `operations`. **Operations has no cancellation authority in v2.1** (single force-cancel authority = administrator; operations monitor, review complaints, and escalate — a deliberate, documented decision).
- **Administrator** — role `admin`; the only force-cancel authority.
- **"Decline" is not "cancel":** at `pending` there is no assigned driver; a driver removing a ride from their queue uses *decline* (A8 → `ride_declines`), which never changes ride status and never touches payments.
- Every cancellation by any actor requires a **reason (5–255 characters)** and is executed by the **same single service method** (§5.4).

### 5.2 Transition & permission matrix

| From status | Passenger (owner) | Assigned driver | Operations | Administrator | To |
|---|:--:|:--:|:--:|:--:|---|
| `pending` | ✅ allowed (R12) | ✖ — decline instead (A8, not cancellation) | ✖ | ✅ force-cancel (R27) | `cancelled` |
| `accepted` | ✅ allowed (R12) | ✅ allowed (A9, `to_status=cancelled`) | ✖ | ✅ force-cancel (R27) | `cancelled` |
| `driver_arriving` | ✅ allowed (R12) | ✅ allowed (A9, `to_status=cancelled`) | ✖ | ✅ force-cancel (R27) | `cancelled` |
| `in_progress` | ✖ | ✖ | ✖ | ✅ force-cancel only (R27) | `cancelled` |
| `completed` | ✖ **never** | ✖ **never** | ✖ **never** | ✖ **never** (409) | — terminal |
| `cancelled` | ✖ terminal | ✖ terminal | ✖ terminal | ✖ terminal | — terminal |

**Explicit rule:** a `completed` ride can never be cancelled by any actor, including the administrator. The attempt returns HTTP **409** with a clear message and is covered by tests in P6/P7.

### 5.3 Effects of every allowed cancellation

Common to **all** rows (executed in one transaction with the ride row locked): reason stored in `rides.cancellation_reason`; actor stored in `rides.cancelled_by`; `rides.cancelled_at` set; status → `cancelled`; one `ride_status_history` row appended (`from_status`, `to_status='cancelled'`, `changed_by=actor`, `note=reason`); UI confirms with a modal that names the effect.

| Case | Status | Actor | Driver availability effect | Payment effect |
|---|---|---|---|---|
| **C1** | `pending` | Passenger | none — no driver assigned | `pending → cancelled` |
| **C2** | `pending` | Administrator | none — no driver assigned | `pending → cancelled` |
| **C3** | `accepted` | Passenger | assigned driver `on_trip → available` | `pending → cancelled` |
| **C4** | `accepted` | Assigned driver | own status `on_trip → available` | `pending → cancelled` |
| **C5** | `accepted` | Administrator | assigned driver `on_trip → available` | `pending → cancelled` |
| **C6** | `driver_arriving` | Passenger | assigned driver `on_trip → available` | `pending → cancelled` |
| **C7** | `driver_arriving` | Assigned driver | own status `on_trip → available` | `pending → cancelled` |
| **C8** | `driver_arriving` | Administrator | assigned driver `on_trip → available` | `pending → cancelled` |
| **C9** | `in_progress` | Administrator (only) | assigned driver `on_trip → available` | `pending → cancelled` |

Notes:
- The driver release is guarded (only `on_trip → available`) and therefore idempotent/safe under concurrency.
- Settlement happens **only at completion** (PAY-03); because completed rides are never cancellable, every cancellation meets the payment in `pending` → exactly one transition to `cancelled`. This is why `refunded`/`failed` were removed (PAY-04) and why no cancellation fees exist (`cancellation_fee` removed).
- **DB backstop:** `cancelled` is terminal, so the generated unique columns `rides.active_passenger_id` / `active_driver_id` become NULL — the database itself frees both parties for new rides the moment a cancellation commits (§9.4).

### 5.4 Implementation mapping — one rule, three entry points

| Actor | Entry point | Authorization wrapper |
|---|---|---|
| Passenger | **R12** `POST /passenger/rides/{id}/cancel` | owns ride **and** status ∈ {pending, accepted, driver_arriving} |
| Assigned driver | **A9** `POST /api/driver/rides/{id}/status` with `to_status = cancelled` | assigned driver **and** status ∈ {accepted, driver_arriving}; reason required |
| Administrator | **R27** `POST /operations/rides/{id}/cancel` | role `admin` **and** status ∈ {pending, accepted, driver_arriving, in_progress}; reason required |
| Operations | — no entry point exists (route is admin-only → 403; any direct attempt fails) | — |

All three entry points call the same service — **`RideWorkflow::cancel(ride, actor, reason)`** — which owns the matrix checks, the transaction, the history append, the driver release, and the payment cancellation. There is no second cancellation implementation anywhere. A9 distinguishes “advance status” from “cancel” server-side; a passenger session on A9 → 403; driver cancellation of `in_progress` or `completed` → 409.

### 5.5 Consistency map — where every layer enforces or verifies this rule

| Layer | Where |
|---|---|
| Functional requirements | BOOK-05 (§4.3), TRIP-02/TRIP-05 (§4.5), PAY-03/PAY-04 (§4.6) |
| State diagram | §9.7 (cancellation edges drawn from the matrix; `completed` marked non-cancellable) |
| Database logic | §9.4 (transaction, locks, generated-column release), §9.5 (history preserved) |
| Service | single `RideWorkflow::cancel` implementation (§5.4) |
| Web routes | R12 (passenger), R27 (admin) |
| API route | A9 cancellation branch (assigned driver) |
| Permissions matrix | §7 — three cancellation rows + the "never completed" row |
| Privacy | §8.1 — cancellation reason visible to ride participants, operations, and admin only |
| UI | Buttons rendered from the same matrix, but the server is authoritative; confirmation modal names the effect (driver release, payment void) |
| Tests | P3 (C1 + forbidden passenger cells), P4 (C4/C7 + driver-forbidden cells), P6 (C2/C5/C8/C9 + completed → 409 + operations denied), P7 matrix regression C1–C9 + all forbidden cells (§13, §16) |

---

## 6. Non-functional requirements (unchanged from v2.0)

NFR-01 prepared statements only · NFR-02 `e()` escaping · NFR-03 CSRF everywhere, rotated · NFR-04 hardened sessions · NFR-05 hardened uploads · NFR-06 server-side authorization + privacy serialization · NFR-07 no secrets in repo · NFR-08 transactional race safety · NFR-09 masked errors + logging · NFR-10 responsive Bootstrap UI · NFR-11 accessibility · NFR-12 performance · NFR-13 maintainability · NFR-14 integrity (FK/UNIQUE/DECIMAL) · NFR-15 transparency (simulation labeled) · NFR-16 portability · NFR-17 executed-only test evidence.

---

## 7. Role permissions matrix (cancellation rows added/corrected in v2.1)

Legend: ✅ allowed · ✖ forbidden · **Own** = owned by session user · **Assigned** = assigned to that driver · **Shared** = page for Operations and Admin with per-action gating.

| Capability | Guest | Passenger | Driver | Operations | Admin |
|---|:--:|:--:|:--:|:--:|:--:|
| Landing, public alternatives, public estimate (R1, R2, A1) | ✅ | ✅ | ✅ | ✅ | ✅ |
| Register / login / logout (R3–R7) | ✅ (auth) | ✅ | ✅ | ✅ | ✅ |
| Passenger dashboard, book, own rides (R8–R11) | ✖ | ✅ | ✖ | ✖ | ✖ |
| **Cancel own ride (R12) — statuses `pending`, `accepted`, `driver_arriving`; reason mandatory (§5)** | ✖ | ✅ Own | ✖ | ✖ | ✖ (admin uses R27) |
| **Cancel assigned ride (A9 `to_status=cancelled`) — statuses `accepted`, `driver_arriving`; reason mandatory (§5)** | ✖ | ✖ | ✅ Assigned | ✖ | ✖ (admin uses R27) |
| **Force-cancel any non-terminal ride (R27) — statuses up to `in_progress`; reason mandatory; `completed` → 409** | ✖ | ✖ | ✖ | ✖ | ✅ |
| **Cancel a `completed` ride** | ✖ | ✖ | ✖ | ✖ | ✖ never (§5.2) |
| Rate counterpart (R13, R18) | ✖ | ✅ (own completed) | ✅ (assigned completed) | ✖ | ✖ |
| File / view own complaints (R14–R15) | ✖ | ✅ | ✅ | ✖ | ✖ |
| Availability counts via A2 (aggregate) | ✅ | ✅ | — | ✅ (full list) | ✅ (full list) |
| Driver dashboard, own vehicles, profile, uploads (R16–R23) | ✖ | ✖ | ✅ | ✖ | ✖ |
| Accept/reject, status advance, availability toggle (A5–A9) | ✖ | ✖ | ✅ Assigned | ✖ | ✖ |
| Operations dashboard (R24) | ✖ | ✖ | ✖ | ✅ | ✖ |
| Monitor all rides + detail (R25–R26) | ✖ | ✖ | ✖ | ✅ | ✅ Shared |
| Complaints queue/detail + AJAX load/update (R28–R29, A11–A12) | ✖ | ✖ | ✖ | ✅ | ✅ Shared |
| Admin dashboard + statistics (R30, A10) | ✖ | ✖ | ✖ | ✖ | ✅ |
| Manage users / drivers / vehicles (R31–R40) | ✖ | ✖ | ✖ | ✖ | ✅ |
| Fare settings (R41–R42) | ✖ | ✖ | ✖ | ✖ | ✅ |
| Alternative transport CRUD (R43–R48) | ✖ | ✖ | ✖ | ✖ | ✅ |
| Platform settings — city, region, currency display (R49–R50) | ✖ | ✖ | ✖ | ✖ | ✅ |

Enforcement layers: route middleware (role), controller ownership checks, `RideWorkflow` matrix (cancellation), DB constraints. Hiding buttons is never the control.

---

## 8. Data visibility & driver privacy

### 8.1 Visibility matrix (cancellation reason row added in v2.1)

| Data element | Guest | Passenger | Driver | Operations / Admin |
|---|:--:|:--:|:--:|:--:|
| Available-driver **counts** by category (A2) | ✅ | ✅ | — | ✅ |
| Available-driver **list** | ✖ | ✖ | ✖ | ✅ (A2 full payload) |
| Driver identity/photo/rating/vehicle | ✖ | **only if assigned to own ride, status ≥ `accepted`** | own record + assigned-ride passenger info | ✅ |
| Driver phone / email | ✖ | ✖ (never, any stage) | own | ✅ |
| Passenger identity to driver | ✖ | — | **only after accepting** (first name + rating) | ✅ |
| Passenger phone / email | ✖ | — | ✖ | ✅ |
| Pickup/destination in driver queue (pre-accept) | ✖ | — | ✅ (endpoints, distance, fare — no identity) | ✅ |
| Ride payment + fare snapshot | ✖ | own rides | assigned rides (amount only) | ✅ |
| **Cancellation reason & cancelled-by** | ✖ | own rides | assigned rides | ✅ |

### 8.2 Rules encoded in the implementation (unchanged)

A2 branches on session role (aggregates vs full list); A4/ride views serialize driver/vehicle fields only post-acceptance; matching runs exclusively server-side; identity always from session.

---

## 9. Database design (revised)

### 9.1 Conventions (unchanged)

InnoDB, `utf8mb4_unicode_ci`; `snake_case`; `*_id` PKs; money `DECIMAL(10,2)`; percentages `DECIMAL(5,2)`; coordinates `DECIMAL(9,6)`; status `ENUM` also validated in PHP; all FK actions `ON DELETE RESTRICT`, `ON UPDATE RESTRICT`; timestamps everywhere applicable.

### 9.2 Tables (14) — v2.1 amendments marked

#### `users` — unchanged
PK `user_id`; UNIQUE `email` (lowercased), `phone`; INDEX `role`, `account_status`; columns full_name, email, phone, password_hash, role, account_status, last_login_at, timestamps. No hard delete. 1→0..1 `drivers`; 1→N rides/ratings/complaints/alternative_transport/settings/fare_settings.

#### `drivers` — unchanged
PK `driver_id`; UNIQUE `user_id`, `license_number`; INDEX (`availability`,`approval_status`), `availability`; columns approval_status, availability (`offline|available|on_trip`), photo_path, rating_avg, rating_count, total_trips. FK user_id → users (UNIQUE = 1:1). `availability` remains the single matching source of truth; released by `RideWorkflow::cancel` per §5.3.

#### `vehicles` — unchanged
PK `vehicle_id`; UNIQUE `plate_number`; FK driver_id → drivers; status `active|inactive`; image_path. Soft delete while referenced.

#### `payment_methods` — unchanged
PK `method_id`; UNIQUE `code`; `kind ENUM(cash|simulated_card)`; is_active; sort_order. Seed-managed.

#### `fare_settings` — v2.1: `cancellation_fee` **removed**
PK `fare_setting_id`; UNIQUE generated `active_marker` (one active version); INDEX `is_active`; columns currency (**seed EGP**), base_fare, price_per_km, price_per_minute, booking_fee, service_fee_percent, min_fare, avg_speed_kmh, pickup_buffer_minutes, default_distance_km, is_active, effective_from, updated_by. FK updated_by → users. No cancellation fees are charged anywhere in v2.1, so the column was removed rather than left dead.

#### `landmarks` — v2.1: seed content is Badr-City-context fictional demo data
PK `landmark_id`; INDEX `area`, `is_active`; columns name, area, latitude, longitude, is_active, **is_demo = 1 for every seeded row (§3.4)**.

#### `rides` — unchanged structurally
PK `ride_id`; INDEX (`passenger_id`,`status`), (`driver_id`,`status`), (`status`,`requested_at`), `requested_at`; **UNIQUE generated** `active_passenger_id`, `active_driver_id` (NULL unless non-terminal → DB-enforced one-active-ride rule; terminal `cancelled`/`completed` free both slots, which is exactly what §5.3 relies on). Columns incl. cancellation_reason, cancelled_by, cancelled_at; FKs to users (passenger, cancelled_by), drivers, vehicles, landmarks ×2, fare_settings. Payment method lives only in `payments`.

#### `ride_status_history` — unchanged
Append-only; every transition **and** every cancellation row written by `RideWorkflow`; FKs ride_id → rides, changed_by → users.

#### `ride_declines` — unchanged
UNIQUE (`ride_id`,`driver_id`); decline ≠ cancellation (§5.1).

#### `payments` — v2.1: status enum simplified
PK `payment_id`; UNIQUE `ride_id`; INDEX `status`, `payment_method_id`; columns ride_id, payment_method_id, amount, **status ENUM(`pending|simulated_paid|cancelled`)**, transaction_reference, paid_at, notes. FKs ride_id → rides (UNIQUE), payment_method_id → payment_methods. `refunded`/`failed` removed — unreachable under settle-at-completion + no-cancel-after-completion (PAY-04). No card fields exist.

#### `ratings` — unchanged
PK `rating_id`; UNIQUE (`ride_id`,`rater_role`); FKs ride/ratee/rater; stars 1–5; validity rules per RATE-03/04.

#### `complaints` — unchanged
PK `complaint_id`; status `open|under_review|resolved|rejected|closed`; resolution notes; never deleted.

#### `alternative_transport` — v2.1: seed content fictional/sample (§3.4)
PK `alt_id`; `data_source ENUM(sample|manual)`; FK created_by → users; hard delete only when unreferenced (confirm modal).

#### `settings` — v2.1: official geography keys
PK `setting_key`; columns setting_value, description, updated_by, updated_at; FK updated_by → users.
Seeded keys: **`city_name = 'Badr City'`**, **`city_region = 'Cairo, Egypt'`**, `currency_display = 'EGP'`, `demo_mode = '1'`, `support_contact = 'support@gotogether.local'` (demo). Read through the `Setting` model; no city string hardcoded anywhere.

### 9.3 Schema changes vs v1.0 and v2.0 (cumulative)

| Change | Version | Reason |
|---|---|---|
| `rides.payment_method_id` removed; method only in `payments` | v2.0 | Eliminate redundant payment-method storage |
| Generated-column unique indexes on `rides`, `fare_settings` | v2.0 | DB-level one-active-ride / one-active-tariff backstops |
| `settings` table added; `audit_logs` removed | v2.0 | Configurable city; audit log out of scope |
| `fare_settings.default_distance_km` added | v2.0 | Defined fallback distance |
| All FKs RESTRICT + deletion-policy table | v2.0 | Historical integrity |
| **`payments.status` simplified to `pending|simulated_paid|cancelled`** | **v2.1** | Only reachable states (§5.3, PAY-04) |
| **`fare_settings.cancellation_fee` removed** | **v2.1** | No fees charged; avoids dead configuration |
| **`settings` seed keys fixed for Badr City / Cairo / EGP** | **v2.1** | Official geography (§3.2, §3.4) |
| **ERD structurally unchanged** | **v2.1** | Only enum values and seed/config content changed |

### 9.4 Concurrency & integrity safety (explained for the exam)

1. **Primary — application transactions:** booking, accept, status advance, completion, and **every cancellation** run in transactions that lock the ride row (`SELECT … FOR UPDATE`) before validating; competing operations serialize and lose with 409. A cancellation and a simultaneous completion cannot both commit (the second sees a terminal status).
2. **Secondary — DB backstops:** generated-column unique indexes make a second active ride for the same driver/passenger physically impossible. On cancellation the generated columns become NULL, so the slot is released atomically by the same commit.
3. **Portability:** supported on XAMPP MariaDB ≥ 10.4 / MySQL ≥ 5.7; documented fallback (remove the generated columns; transactions remain authoritative).

### 9.5 Deletion policy (unchanged; cancellation note added)

| Entity | Hard delete? | Mechanism |
|---|---|---|
| users | ✖ | suspend |
| drivers | ✖ | suspend |
| vehicles | ✖ if referenced | deactivate |
| **rides** | ✖ | status `cancelled` only — cancellation never deletes anything (§5.3) |
| payments, ratings, complaints, history, declines | ✖ | status fields only |
| fare_settings | ✖ | version history retained |
| payment_methods | ✖ | deactivate (seed-managed) |
| alternative_transport | ✅ only when unreferenced | confirm modal |
| landmarks, settings | ✖ | update/deactivate only |

### 9.6 ERD (Mermaid — render at mermaid.live; the in-app Markdown preview does not execute Mermaid)

```mermaid
erDiagram
    USERS ||--o| DRIVERS : "has driver profile"
    USERS ||--o{ RIDES : "requests as passenger"
    DRIVERS ||--o{ RIDES : "serves"
    DRIVERS ||--o{ VEHICLES : "registers"
    DRIVERS ||--o{ RIDE_DECLINES : "declines"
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
        varchar cancellation_reason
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

### 9.7 State machines — v2.1 (cancellation edges per §5)

```
Ride forward path (assigned driver only, A9):
  pending ──accept(A7)──▶ accepted ──▶ driver_arriving ──▶ in_progress ──▶ completed  [terminal, NEVER cancellable]

Cancellation edges (§5.2 — actor labels are authoritative):
  pending          ──cancel──▶ cancelled   (passenger C1 | admin C2)
  accepted         ──cancel──▶ cancelled   (passenger C3 | assigned driver C4 | admin C5)
  driver_arriving  ──cancel──▶ cancelled   (passenger C6 | assigned driver C7 | admin C8)
  in_progress      ──cancel──▶ cancelled   (admin only C9)
  completed        ───────────────────────  no cancellation, ever (409)
  cancelled        ───────────────────────  terminal

Driver availability: offline ⇄ available ; available → on_trip (accept, transactional)
                     on_trip → available (completion OR any cancellation C3–C9, idempotent guard)
Driver approval:     pending → approved ⇄ suspended
Complaint:           open → under_review → resolved|rejected → closed (notes required on resolve/reject)
Payment:             pending → simulated_paid (completion only)
                     pending → cancelled (any §5 cancellation)
                     (simulated_paid → — no further transitions: completed rides are never cancelled)
```

---

## 10. MVC architecture

### 10.1 Request lifecycle (unchanged)

`.htaccess` → `public/index.php` → bootstrap → `Request` → `Router` (route tables in `routes/`) → middleware (Auth → Role → CSRF) → controller → Models/Services → `View` with layout or JSON envelope → `ErrorHandler` (log + generic 500).

### 10.2 Core classes (unchanged — 13 files)

`App`, `Router`, `Request`, `Response`, `Controller`, `Model`, `Database` (**Singleton**: private constructor, private static instance, `getInstance()` — used by every model), `View` (`e()`), `Session`, `Validator`, `Csrf`, `Uploader`, `ErrorHandler`.

### 10.3 Middleware / Services / Models / Controllers — v2.1 (ComplaintPageController added)

- **Middleware (5):** `Auth`, `Guest`, `Role`, `Csrf`, `LoginThrottle`.
- **Services (3):** `FareCalculator` (distance/ETA/breakdown), `DriverMatcher` (candidates, atomic accept/reject), **`RideWorkflow`** (forward transition map, history append, payment settlement, driver release, **cancellation matrix enforcement via `cancel()` — the single implementation referenced by §5.4**).
- **Models (14):** User, Driver, Vehicle, PaymentMethod, FareSetting, Landmark, Ride, RideStatusHistory, RideDecline, Payment, Rating, Complaint, AlternativeTransport, Setting. All SQL lives here (prepared statements only).
- **Controllers (13):**
  - Web (7): `HomeController`, `AuthController`, `PassengerController`, `DriverController`, **`ComplaintPageController`** *(added v2.1 — handles R14–R15, the shared passenger/driver complaint page)*, `OperationsController`, `AdminController`.
  - API (6): `Api\FareApiController`, `Api\RideApiController`, `Api\DriverApiController`, `Api\AvailabilityApiController`, `Api\StatsApiController`, `Api\ComplaintApiController`.

### 10.4 JSON envelope (unchanged)

`{ success, data, message, errors }`; codes 200/201/400/401/403/404/409/419/422/500. `core.js` + role scripts (§ see folder structure). Serializers obey §8.

---

## 11. Folder structure (v2.1 — ComplaintPageController added)

```
GoTogether/
├── app/
│   ├── Core/                    App, Router, Request, Response, Controller, Model, Database,
│   │                            View, Session, Validator, Csrf, Uploader, ErrorHandler
│   ├── Controllers/             HomeController, AuthController, PassengerController,
│   │                            DriverController, ComplaintPageController, OperationsController,
│   │                            AdminController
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
│       ├── complaints/          index.php            (shared passenger│driver — ComplaintPageController)
│       ├── operations/          dashboard.php, rides.php, ride-show.php,
│       │                        complaints.php, complaint-show.php   (shared ops+admin)
│       ├── admin/               dashboard.php, users.php, user-form.php, drivers.php,
│       │                        vehicles.php, fare-settings.php, alternatives.php,
│       │                        alternative-form.php, settings.php
│       └── errors/              403, 404, 419, 500
├── config/                      app.php (timezone Africa/Cairo), database.php (git-ignored),
│                                database.example.php
├── routes/                      web.php, api.php
├── database/                    schema.sql, seed.sql                    (P1)
├── public/                      ← ONLY served directory (vhost DocumentRoot)
│   ├── index.php · .htaccess (rewrite → index.php)
│   ├── assets/                  css/app.css; js/core.js + role scripts; images/;
│   │                            vendor/bootstrap/ (local Bootstrap 5.3)
│   └── uploads/                 .htaccess (engine off), avatars/, vehicles/
├── storage/logs/app.log         git-ignored (.gitkeep kept)
├── tests/                       run_smoke.php, concurrency_accept.php, checklist.md
├── docs/                        PHASE_A_PLANNING.md, _v2.md, _v2.1.md, ERD.md, GRADING_MAP.md
├── .htaccess                    fallback shim (rewrite into public/, deny sensitive paths)
├── .gitignore                   config/database.php, uploads/*, logs/*
└── README.md                    (Phase D)
```

---

## 12. Page & route list (final — 62 routes, unchanged count)

All POSTs require CSRF. Route IDs are fixed. Cancellation-related annotations marked **v2.1**.

### 12.1 Public & authentication (R1–R7)

| ID | Method | Path | Handler | Access |
|---|---|---|---|---|
| R1 | GET | `/` | HomeController@index | Public (city label from settings) |
| R2 | GET | `/alternative-transport` | HomeController@alternatives | Public |
| R3 | GET | `/login` | AuthController@showLogin | Guest |
| R4 | POST | `/login` | AuthController@login | Guest |
| R5 | GET | `/register` | AuthController@showRegister | Guest |
| R6 | POST | `/register` | AuthController@register | Guest |
| R7 | POST | `/logout` | AuthController@logout | Auth |

### 12.2 Passenger (R8–R13) and shared complaints (R14–R15)

| ID | Method | Path | Handler | Access |
|---|---|---|---|---|
| R8 | GET | `/passenger/dashboard` | PassengerController@dashboard | passenger |
| R9 | GET | `/passenger/book` | PassengerController@book | passenger |
| R10 | GET | `/passenger/rides` | PassengerController@rides | passenger (own) |
| R11 | GET | `/passenger/rides/{id}` | PassengerController@showRide | passenger (own) — tracking + rate form when completed |
| **R12** | POST | `/passenger/rides/{id}/cancel` | PassengerController@cancelRide | **passenger (own; statuses `pending`/`accepted`/`driver_arriving`; reason mandatory — §5 C1/C3/C6)** |
| R13 | POST | `/passenger/rides/{id}/rate` | PassengerController@rateDriver | passenger (own, completed) |
| R14 | GET | `/complaints` | **ComplaintPageController@index** | passenger, driver — own list + inline create form |
| R15 | POST | `/complaints` | **ComplaintPageController@store** | passenger, driver |

### 12.3 Driver (R16–R23)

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

### 12.4 Operations (shared with Admin where the brief overlaps, R24–R29)

| ID | Method | Path | Handler | Access |
|---|---|---|---|---|
| R24 | GET | `/operations/dashboard` | OperationsController@dashboard | operations |
| R25 | GET | `/operations/rides` | OperationsController@rides | operations, admin |
| R26 | GET | `/operations/rides/{id}` | OperationsController@showRide | operations, admin |
| **R27** | POST | `/operations/rides/{id}/cancel` | OperationsController@cancelRide | **admin ONLY — statuses `pending`…`in_progress`; `completed` → 409; reason mandatory (§5 C2/C5/C8/C9)** |
| R28 | GET | `/operations/complaints` | OperationsController@complaints | operations, admin |
| R29 | GET | `/operations/complaints/{id}` | OperationsController@showComplaint | operations, admin |

### 12.5 Administrator (R30–R50)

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
| R40 | POST | `/admin/vehicles/{id}` | AdminController@updateVehicle |
| R41 | GET | `/admin/fare-settings` | AdminController@fareSettings |
| R42 | POST | `/admin/fare-settings` | AdminController@updateFareSettings |
| R43 | GET | `/admin/alternatives` | AdminController@alternatives |
| R44 | GET | `/admin/alternatives/create` | AdminController@showCreateAlternative |
| R45 | POST | `/admin/alternatives` | AdminController@storeAlternative |
| R46 | GET | `/admin/alternatives/{id}/edit` | AdminController@editAlternative |
| R47 | POST | `/admin/alternatives/{id}` | AdminController@updateAlternative |
| R48 | POST | `/admin/alternatives/{id}/delete` | AdminController@deleteAlternative |
| R49 | GET | `/admin/settings` | AdminController@settings |
| R50 | POST | `/admin/settings` | AdminController@updateSettings |

### 12.6 API / AJAX (A1–A12)

| ID | Method | Path | Handler | Access | Purpose |
|---|---|---|---|---|---|
| A1 | POST | `/api/fare/estimate` | FareApiController@estimate | Public | Fare + ETA preview (AJAX-07) |
| A2 | GET | `/api/availability/summary` | AvailabilityApiController@summary | Public / passenger / ops / admin | Role-aware availability (AJAX-01, privacy §8) |
| A3 | POST | `/api/rides` | RideApiController@store | passenger | Async booking (AJAX-02) |
| A4 | GET | `/api/rides/{id}/track` | RideApiController@track | participant / ops / admin | Tracking poll (AJAX-03, TRACK-04) |
| A5 | GET | `/api/driver/requests` | DriverApiController@pendingQueue | driver | Queue refresh (AJAX-07) |
| A6 | POST | `/api/driver/availability` | DriverApiController@toggleAvailability | driver | Availability toggle (AJAX-04) |
| A7 | POST | `/api/driver/rides/{id}/accept` | DriverApiController@accept | driver | Atomic accept (MATCH-03) |
| A8 | POST | `/api/driver/rides/{id}/reject` | DriverApiController@reject | driver | Decline — **not cancellation** (§5.1) |
| **A9** | POST | `/api/driver/rides/{id}/status` | DriverApiController@updateStatus | assigned driver | **Advance status OR cancel: `to_status=cancelled` allowed only from `accepted`/`driver_arriving`, reason required (§5 C4/C7); passenger session → 403; `in_progress`/`completed` cancel → 409** (AJAX-03) |
| A10 | GET | `/api/stats` | StatsApiController@index | operations, admin | Dashboard statistics (AJAX-05) |
| A11 | GET | `/api/complaints/{id}` | ComplaintApiController@show | operations, admin | Complaint detail (AJAX-06) |
| A12 | POST | `/api/complaints/{id}/status` | ComplaintApiController@updateStatus | operations, admin | Complaint update (AJAX-06) |

**Note (v2.1):** driver cancellation was deliberately implemented as a branch of A9 rather than a new route, so the route table stays at 62 and there remains exactly one server-side cancellation implementation (§5.4). Cancellation itself is a classic form POST (R12/R27) with a confirmation modal, so no AJAX is required for it; AJAX requirements are unaffected.

---

## 13. Implementation plan — 7 phases (each reviewed before the next)

**Rules:** at the end of every phase I present the working files with paths, responsibilities, dependencies, and how to test them, and I **stop for review**. No placeholder code ships. **Route-registration rule (clarified v2.1):** each phase registers only the routes whose handlers exist; unregistered URLs return 404 (never a fatal error), so the app is runnable from P1 onward.

### 13.1 Phases

#### P1 — Foundation, core, database
- **Objective:** bootable MVC skeleton + real Singleton PDO + complete schema/seed proving the data model.
- **Files:** `config/app.php` (timezone **Africa/Cairo**), `config/database.example.php` (+ local `database.php`), `.gitignore`, root `.htaccess`, `public/.htaccess`, `public/index.php`; Core: `App`, `Router`, `Request`, `Response`, `Database`, `Model`, `Controller`, `View`, `Session`, `Csrf`, `ErrorHandler`; `database/schema.sql` (14 tables per §9), `database/seed.sql` (**Badr City demo dataset per §3.4**, incl. one seeded cancelled ride per path C1/C3/C4/C9); `tests/run_smoke.php` (first assertions).
- **Verification checklist:** schema+seed import twice cleanly; FK/unique violations rejected; Singleton proof (two models, one PDO instance; `new Database()` fails); 404/500 with logged error, generic output; direct HTTP access to `app/`, `config/`, `database/`, `routes/`, `storage/`, `tests/`, `docs/` returns 403 (fallback layout); session cookie flags verified; **seed contains `settings.city_name='Badr City'`, no real place/operator/schedule names, and demo badges data present**.
- **Review stop.**

#### P2 — Authentication, roles & UI shell
- **Objective:** working auth, four protected dashboards, full role-gate matrix, public landing.
- **Files:** `AuthController`, `User` model, `Validator`, middleware (`Auth`, `Guest`, `Role`, `Csrf`, `LoginThrottle`), layouts + partials + `app.css`, auth views, landing view (R1), four dashboards with role-scoped counters, errors 403/419/404/500; route tables register R1–R7 + dashboards.
- **Checklist:** registration valid/invalid/duplicate; login valid/wrong/suspended/throttled; redirect-back; logout POST+CSRF; each role probes all other role URLs → 403; guest → login redirect; dashboards differ per role; unregistered routes → 404 (not fatal).
- **Review stop.**

#### P3 — Booking, fare estimate, payment records, passenger cancellation
- **Objective:** passenger books with live estimate; ride + payment + history created atomically; **C1 cancellation live**.
- **Files:** `FareCalculator`; **`RideWorkflow` (delivered here: `cancel()` with matrix enforcement + history append, per §5.4 — moved from P4 in v2.1)**; models `Landmark`, `FareSetting`, `PaymentMethod`, `Ride`, `Payment`, `RideStatusHistory`; `PassengerController` (R8–R12); `FareApiController` (A1); `RideApiController@store` (A3); passenger views ×4; `passenger.js`, `public.js`.
- **Checklist:** fare math assertions (min-fare floor, service %, landmark vs default-distance fallback); 422 matrix on booking; inactive method rejected; one-active-ride rule (double submit blocked); payment row 1:1 pending with reference; **C1 test:** passenger cancels own `pending` ride → ride cancelled, payment `cancelled`, history row with actor+reason, driver untouched; **forbidden cells:** passenger cancels another passenger's ride → 403/404; passenger attempts cancel of a `completed` seed ride → 409.
- **Review stop.**

#### P4 — Driver module, matching, trip workflow, tracking, uploads
- **Objective:** core loop end-to-end with race-safe matching; **driver cancellation (C4/C7) live**.
- **Files:** `DriverMatcher`; **`RideWorkflow` extended** (accept, forward transitions, completion settlement, driver cancel branch); `Uploader`; models `Driver`, `Vehicle`, `RideDecline`; `DriverController` (R16–R23); `DriverApiController` (A5–A9 **incl. cancel branch**); `AvailabilityApiController` (A2); `RideApiController@track` (A4); driver views ×4; `driver.js`; uploads dirs + `uploads/.htaccess`.
- **Checklist:** two parallel accepts → exactly one winner (`concurrency_accept.php`); decline hides ride for that driver only; invalid forward transitions → 409; completion settles payment + releases driver + unlocks rating; tracking poll stops at terminal; **C4/C7 tests:** driver cancels own `accepted`/`driver_arriving` ride → cancelled + payment cancelled + driver back to `available` + history row; **forbidden:** driver cancels `in_progress` → 409; driver cancels another driver's ride → 403; passenger session on A9 → 403; **privacy:** pre-acceptance payload has no driver fields; post-acceptance only assigned driver/vehicle (no phone/email); uploads: valid accepted, >2 MB rejected, disguised `.php` rejected, `uploads/x.php` → 403, old image unlinked.
- **Review stop.**

#### P5 — Ratings, complaints & public alternatives
- **Objective:** trust & support features working; alternatives visible publicly.
- **Files:** models `Rating`, `Complaint`, `AlternativeTransport`; rating handlers (R13, R18); `ComplaintPageController` (R14–R15); `OperationsController@complaints/showComplaint` (R28–R29, completed in P6); `ComplaintApiController` (A11–A12); `HomeController@alternatives` (R2); views `public/alternatives.php`, `complaints/index.php`, `operations/complaints.php`, `operations/complaint-show.php`; `operations.js`.
- **Checklist:** rating rules (completed only, participants only, duplicate blocked DB+app, aggregates update, non-participant rejected); complaint lifecycle with mandatory notes on resolve/reject; A11/A12 loading/empty/error states, no reload; alternatives page badged "Sample data — not live", search works, inactive hidden.
- **Review stop.**

#### P6 — Monitoring, admin management, statistics & settings
- **Objective:** Operations and Admin fully operational; every CRUD and the **admin cancellation cells (C2/C5/C8/C9) demonstrable**.
- **Files:** `OperationsController` (R24–R27; R28–R29 finalized here); `AdminController` (R30–R50); `StatsApiController` (A10); `Setting` model; admin views ×9; `admin.js`.
- **Checklist:** each CRUD exercised — users (create/edit/deactivate; no hard delete), drivers approve/suspend affects matching pool, vehicles edit/deactivate, fare versioning leaves old rides unchanged, alternatives create/edit/delete-with-confirmation, **settings change updates the site-wide city/currency label (Badr City demo)**; **cancellation cells:** C2/C5/C8 (admin cancels pending/accepted/driver_arriving → release where assigned, payment cancelled, history), **C9** (admin force-cancels `in_progress` → driver released, payment cancelled); **completed ride cancel attempt → 409**; **operations role has no cancellation route — R27 access returns 403**; stats (A10) equal equivalent SQL counts; shared `/operations` accessible to admin; pagination/filters correct.
- **Review stop.**

#### P7 — Hardening, integration & full test execution
- **Objective:** security passes, complete consistency, executed evidence.
- **Files:** security edits across the app, completed `tests/run_smoke.php`, `tests/checklist.md` with **executed** results, integration fixes.
- **Checklist:** 18-case matrix from the brief, executed; **cancellation matrix regression: every C1–C9 row executed plus every forbidden cell (passenger in_progress, driver in_progress, anyone on completed, operations anywhere) returning the documented 403/409**; attack probes (SQLi, stored XSS, CSRF replay, IDOR, disguised upload, PHP in uploads, error masking, credential grep); route↔controller↔model↔view consistency audit per §13.2; responsive smoke; A1–A12 envelope/codes.
- **Review stop →** then **Phase C** (integration sign-off) and **Phase D** (README, grading map, demo script, delivery pack).

**Evidence policy (unchanged):** everything executable in my sandbox is genuinely executed; Windows/Apache-only behaviors are delivered as manual steps with expected results, explicitly labeled as not executed by me.

### 13.2 Component inventory & phase-delivery map (new in v2.1 — proves every handler is owned)

**Controllers → routes → phases**

| Controller | Route IDs | Delivered |
|---|---|---|
| HomeController | R1 | P2 |
| | R2 | P5 |
| AuthController | R3–R7 | P2 |
| PassengerController | R8–R11, **R12**, R13 | P3 (R13 handler in P5) |
| ComplaintPageController | R14–R15 | P5 |
| DriverController | R16–R23 | P4 (R18 handler in P5) |
| OperationsController | R24–R27 | P6 (R28–R29 in P5, finalized P6) |
| AdminController | R30–R50 | P6 |
| Api\FareApiController | A1 | P3 |
| Api\RideApiController | A3, A4 | P3 (A4 in P4) |
| Api\DriverApiController | A5–A9 | P4 (A9 cancel branch in P4 via RideWorkflow) |
| Api\AvailabilityApiController | A2 | P4 |
| Api\StatsApiController | A10 | P6 |
| Api\ComplaintApiController | A11–A12 | P5 |

**Models → consumers → phases**

| Model | Used by | Delivered |
|---|---|---|
| User | auth, RBAC, references | P2 |
| Landmark, FareSetting, PaymentMethod | booking/fare | P3 |
| Ride, RideStatusHistory, Payment | booking, workflow, tracking | P3 |
| Driver, Vehicle, RideDecline | driver module, matching | P4 |
| Rating, Complaint, AlternativeTransport | P5 features | P5 |
| Setting | city/currency/demo config | P6 (seed row in P1) |

**Services & middleware → phases:** FareCalculator P3 · RideWorkflow P3 (cancel) → P4 (full workflow) · DriverMatcher P4 · AuthMiddleware/GuestMiddleware/RoleMiddleware/CsrfMiddleware/LoginThrottleMiddleware P2.

**Views → phases:** layouts + partials + errors (404/500 in P1; 403/419 in P2); auth ×2, public/home, four dashboards P2; passenger ×4 P3; driver ×4 P4; complaints/index, public/alternatives, operations/complaints + complaint-show P5; operations dashboard/rides/ride-show + admin ×9 P6.

---

## 14. Academic evaluation mapping — all eight criteria preserved (marks unchanged, total 20)

| Criterion (marks) | Implementation files | How it works | How to test | Exam demonstration (slot) |
|---|---|---|---|---|
| **Authentication (2)** | `AuthController`, `User` model, `Core/Session`, `Core/Csrf`, `Core/Validator`, `LoginThrottleMiddleware`, `Views/auth/*` | hashing, uniqueness, throttling, session regeneration, CSRF logout | register/duplicate/wrong-password/logout; cookie flags | Register + login + logout; show hash in phpMyAdmin (2 min) |
| **Authorization & Role Management (2)** | `Auth|Role|Csrf` middleware, route role lists, ownership checks, `errors/403.php`, R27 admin gate, A9 actor branch | every route declares roles; session-only identity; **cancellation authority differs per actor (§5) and is server-enforced** | role probes across all URLs; curl A9 with passenger cookie → 403; operations on R27 → 403 | Passenger blocked from `/admin/*`; operations blocked from cancel; driver sees A9 cancel button, passenger doesn't (2 min) |
| **MVC Design Pattern (2)** | `app/Core`, `Controllers` (+`Api/`), `Models`, `Services`, `Views`, `routes/*`, `public/index.php` | front controller → router → controller → model/service → view; no SQL in controllers, no HTML in models | trace `/passenger/book` live; rename a view to prove separation | Folder walk + one request trace + view-rename proof (2.5 min) |
| **Singleton Design Pattern (2)** | `app/Core/Database.php` + base `Model` | private constructor, private static instance, `getInstance()`; single PDO for every query | `run_smoke.php` asserts same instance across models; `new Database()` fails | Show class + run singleton assertion (1.5 min) |
| **CRUD Operations (4)** | Users R31–R36; Vehicles R19–R21/R39–R40; Rides R9/R11/**R12**/A3/A9; Complaints R14–R15/R28–R29/A11–A12; Fare R41–R42; Alternatives R43–R48 | create/read/update/soft-delete with validation, ownership, confirmation; **cancellation preserves history (§5)** | per domain: create → list → edit → allowed delete/blocked hard-delete | Create alternative; edit fare version; cancel a ride and show preserved history (3 min) |
| **Upload Files (1)** | `Core/Uploader`, R21, R23, uploads `.htaccess`, display views | triple validation, random names, execution disabled | valid upload; >2 MB; disguised PHP; `.php` URL → 403 | Upload photo; show 3 rejected attempts (1 min) |
| **Ajax Request (4)** | `core.js` + role scripts; A1–A12 `Api/*` | Fetch → real JSON endpoints; server validates; loading/empty/error states | book via A3; toggle A6; A9 advance+cancel; A4 poll; A11/A12; A10 | Run AJAX-01…06 with DevTools network evidence (3 min) |
| **User Interface (3)** | layouts, partials, all role views, `app.css`, local Bootstrap 5.3 | consistent design system, responsive, accessible | viewport checks; keyboard booking; badge consistency | Four dashboards + tracking timeline (1 min) |

---

## 15. Deployment security (vhost primary — unchanged from v2.0)

### 15.1 Recommended: Apache Virtual Host
Enable `mod_rewrite` + `httpd-vhosts.conf`; hosts entry `127.0.0.1 gotogether.local`; vhost with `DocumentRoot "C:/xampp/htdocs/GoTogether/public"`, `Options -Indexes`, `AllowOverride All`, `Require all granted`. Nothing outside `public/` is reachable — the web root **is** the boundary.

### 15.2 Fallback: standard XAMPP `htdocs`
Project at `C:/xampp/htdocs/gotogether`; root `.htaccess` (1) denies `app/ config/ database/ routes/ storage/ tests/ docs/` and `.sql/.md/.log/.example.php` paths with 403; (2) rewrites everything else into `public/`; (3) `public/uploads/.htaccess` disables PHP execution. Caveats: needs `AllowOverride All` + `mod_rewrite`; the vhost layout remains recommended because it protects by filesystem position rather than rule correctness.

### 15.3 Verification matrix (must pass in both layouts)

`/app/Core/Database.php` → 403/404 · `/config/database.php` → 403/404 · `/database/schema.sql` → 403/404 · `/database/seed.sql` → 403/404 · `/storage/logs/app.log` → 403/404 · `/tests/checklist.md` → 403/404 · `/docs/*.md` → 403/404 · `/uploads/anything.php` → 403 · directory listings denied · forced-error page generic with log entry · repo contains no credentials.

---

## 16. Testing approach (v2.1: cancellation suite added)

- `tests/run_smoke.php` — CLI assertions: Singleton identity; password round-trip; fare formula cases; booking validation; one-active-ride guards; transition map; **cancellation matrix: each C1–C9 effect path and each forbidden cell rejected; payment cancelled on cancel; driver release idempotent; completed ride cancel → 409**; rating duplicate block; complaint status rules; stats queries matching A10 output.
- `tests/concurrency_accept.php` — two parallel accepts → exactly one winner; exactly one history winner.
- `tests/checklist.md` — the brief's 18-case matrix **plus** a dedicated cancellation section (C1–C9 + forbidden attempts) and privacy/security cases; each row: steps, expected result, executed status and evidence (or explicit "manual — Windows/Apache" label).

---

## 17. Assumptions — v2.1 status

**Resolved by this revision (no longer open):**
- Demonstration city = **Badr City, Cairo, Egypt**; currency **EGP**; timezone **Africa/Cairo** — all defaults, all configurable via `settings` except timezone (config file).
- All seed landmarks, coordinates, transport operators, and schedules are **fictional demonstration data** by design — labeled in DB and UI; nothing real is claimed.

**Remaining assumptions requiring confirmation:**
1. **UI language** — English only (Arabic would affect layout direction and all views).
2. **Matching model** — broadcast pending queue, first-accept-wins (transactional), not automatic nearest-driver dispatch.
3. **Shared `/operations` pages** for Operations **and** Admin with per-action gating (force-cancel = admin only).
4. **DB race backstops** — generated-column unique indexes (MySQL 5.7+/MariaDB 10.2+), in addition to transactions; documented fallback.
5. **Contact privacy** — passengers never see driver phone/email; drivers never see passenger contact details; ops/admin retain them for complaint handling.
6. **No email/SMS** — admin-assisted password reset; instant activation.
7. **Demo account addresses** — `passenger@demo.local`, `driver@demo.local`, `ops@demo.local`, `admin@demo.local` (password pattern in README only).
8. **Vhost name** — `gotogether.local`.

---

## 18. Approval checkpoint

On approval, implementation begins **exactly at P1** and proceeds phase by phase, each ending with a review stop. Fixed in this document and not to be silently renamed: route IDs (R1–R50, A1–A12), table/column names, the §5 cancellation matrix, and folder paths. Any necessary deviation will be flagged and explained before it is applied.

No PHP, SQL, HTML, CSS, or JavaScript has been generated in this revision.

Phase A complete. Waiting for your approval before starting Phase B.
