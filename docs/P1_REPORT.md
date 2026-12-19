# GoTogether — P1 Delivery Report (Foundation, Core, Database)

**Phase:** B · **Step P1 of 7** · **Status:** delivered, executed, awaiting your review
**Stack:** Native PHP 8.1+ · MySQL/MariaDB (min 10.4) · Bootstrap 5 (from P2) · Fetch API (from P3) · custom MVC · PDO Singleton

This report lists every P1 file with its responsibility, how to test it, and — for every claim — **whether it was actually executed here or must be run by you on XAMPP**. Nothing below is reported as passed without a real execution log.

---

## 1. Approved corrections applied (recorded for traceability)

| Correction | Where applied |
|---|---|
| **1. Login throttling removed** | No `LoginThrottleMiddleware` exists anywhere; no rate-limit rule and no `login_attempts` table is planned. The v2.1 promise of throttling is withdrawn. Generic "Invalid email or password" message **stays** (delivered in P2's `AuthController`; noted in §9 below). |
| **2. CRUD delete coverage** | New routes **R51** `POST /admin/vehicles/{id}/delete` (hard delete only when no rides reference the vehicle; otherwise blocked with a clear message) and **R52** `POST /operations/complaints/{id}/archive` (admin only, soft delete via `is_archived`). **Route count is now 64** (52 web + 12 API). The `complaints.is_archived` column is **already in P1's schema** (defaults 0, indexed); the seed includes one archived complaint so R52's hidden-from-lists behaviour is demonstrable in P6. Deletion-policy table updated in §8. |
| **3. Driver accounts via admin form** | `users.role='driver'` rows are created only through R32/R33, which will also create the `drivers` row (`license_number`, `approval_status='pending'`) in one transaction (P6). The schema supports it now: `drivers.user_id` is UNIQUE, `license_number` UNIQUE. Seed driver 4 is `pending` so the approval path (R38) is demonstrable. No driver self-registration exists in any route. |
| **4. ERD + MariaDB minimum** | ERD gains `DRIVERS ||--o{ RIDE_DECLINES` (logically already true via FK; recorded in §7). **MariaDB 10.4** is stated as the minimum in `database/schema.sql` header, this report, and is the exact server version used for the executions below (10.4.34). |
| **5. No false test claims** | Every execution in this report was run in this sandbox: static **PHP 8.4.1** CLI + **MariaDB 10.4.34** (installed into sandbox cache, outside the project). Windows/Apache-only behaviours are **not** claimed — they appear in §6 as steps for you to run on XAMPP. |

---

## 2. What P1 delivers (working scope)

- A bootable **custom MVC kernel**: single front controller, PSR-4-style autoloader, router with `{id}` placeholders, request/response abstractions, view + layout rendering, error handler with private logging, session bootstrap, CSRF scaffold (enforcement switches on in P2).
- The **PDO Database Singleton** used by every model through the base `Model` class — including clone/wakeup guards and generic failure handling.
- The **complete 14-table MySQL schema** (all constraints, foreign keys, indexes, generated-column guards) — the data foundation every later phase builds on.
- The **complete demonstration seed**: 10 accounts (4 roles + pending driver + suspended user), 8 rides across all reachable statuses with exact fare snapshots, full status history including two cancellations (C1 passenger / C4 driver), payments in all three states, both-direction ratings with consistent driver aggregates, complaints including one archived, sample alternatives with fictional operators, and the settings row naming **Badr City / Cairo, Egypt / EGP**.
- **Executable test evidence**: 16 smoke checks + 9 HTTP checks (below), plus the XAMPP checklist in §6.
- **Honest environment note:** PHP and MariaDB were not preinstalled in my sandbox. I installed static PHP 8.4.1 and MariaDB 10.4.34 into `~/.cache` (outside the project) so the database import, constraint tests, and HTTP tests ran for real. This means the SQL and PHP were executed — not merely written.

---

## 3. File inventory & responsibilities

### 3.1 Configuration

| File | Responsibility |
|---|---|
| `config/app.php` | App name, **timezone Africa/Cairo**, debug flag, pagination, upload limits, session cookie settings. No secrets. |
| `config/database.example.php` | Committed template (host/port/db/user/pass). |
| `config/database.php` | **Local, git-ignored** credentials (XAMPP defaults: root, empty password, database `gotogether`). |
| `.gitignore` | Excludes `config/database.php`, uploads, logs; keeps folder placeholders. |

### 3.2 Core (framework)

| File | Responsibility |
|---|---|
| `public/index.php` | Front controller: defines base path, boots autoloader + error handler, runs `App`. |
| `app/Core/bootstrap.php` | Autoloader (`App\` → `app/`), `e()` HTML-escaping helper, `app_path()`. |
| `app/Core/App.php` | Kernel: config, timezone, error registration, session, loads route files, dispatches. |
| `app/Core/Router.php` | Route table, `{id}` → int params, middleware chain hook, per-route dispatch, HTML 404 vs JSON 404, POST CSRF guard call. |
| `app/Core/Request.php` | Method, clean path, scalar/array input, JSON body, headers, IP. |
| `app/Core/Response.php` | JSON envelope (`ok`/`error`), redirects, explicit status codes. |
| `app/Core/Database.php` | **Singleton**: private constructor, private static `$instance`, `getInstance()`, clone/wakeup guards, one shared PDO, MySQL-vs-SQLite config handling, generic failure message + log. |
| `app/Core/Model.php` | Base for all models: pulls PDO from the singleton; `query/fetchOne/fetchAll/insert/execute/transaction` — all prepared statements. |
| `app/Core/Controller.php` | Base controller: `view()`, `redirect()`, `json()`. |
| `app/Core/View.php` | Template + layout rendering with output buffering; missing template raises a handled error. |
| `app/Core/Session.php` | Hardened session start (`httponly`, `samesite=Lax`, custom name), regenerate/destroy helpers. |
| `app/Core/Csrf.php` | Token issue/rotate; `guard()` called by router on POSTs — **inactive until P2 installs tokens** (documented in code and report). |
| `app/Core/ErrorHandler.php` | Warnings→exceptions, `display_errors=0`, private log line, generic 500 page/JSON. **Response never contains exception text, even in debug mode** (see §5). |
| `app/Views/layouts/app.php` | Base layout (inline CSS so it renders in any preview), brand header, footer. |
| `app/Views/public/status.php` | Temporary P1 status page (replaced by the real landing page in P2). |
| `app/Views/errors/404.php`, `419.php`, `500.php` | Error views. |
| `app/Controllers/HomeController.php` | Serves the P1 status page and `/health` JSON (test aid). |
| `routes/web.php` | R1 `/` and `/health` only — a route is registered only when its handler exists (unregistered URLs → 404, never fatal). |
| `routes/api.php` | Empty; A1–A12 register in their phases. |

### 3.3 Web-root protection

| File | Responsibility |
|---|---|
| `public/.htaccess` | Rewrites all non-file requests to `index.php`; blocks PHP execution under `/uploads/`; `-Indexes`. |
| `.htaccess` (root) | **Fallback layout only**: 403 for `app|config|database|routes|storage|tests|docs` and for `.sql/.md/.log/.ini/.sh` files and dotfiles; rewrites into `public/`. |
| `public/uploads/.htaccess` | Disables PHP engine/handlers, allows only `jpg|jpeg|png|webp`. |

### 3.4 Database

| File | Responsibility |
|---|---|
| `database/schema.sql` | 14 InnoDB tables, utf8mb4, all FKs `RESTRICT`, indexes, CHECK on stars, ENUM statuses, **two generated-column UNIQUE guards** on rides, **one-active** guard on fare_settings, `complaints.is_archived`. Target stated as MariaDB ≥ 10.4 / MySQL ≥ 5.7. |
| `database/seed.sql` | Full demonstration dataset, all data labelled fictional/sample, demo password hash documented in README (Phase D) only. |
| `database/schema.sqlite.sql`, `database/seed.sqlite.sql` | **Test twins only** (generated), used by CI-style runs where MySQL is absent; never used by the application. |

### 3.5 Tests & tools

| File | Responsibility |
|---|---|
| `tests/run_smoke.php` | 16 executed assertions (singleton, constraints, seed integrity). |
| `tests/http_smoke.php` | 9 executed HTTP assertions against a running server. |
| `tests/bootstrap_test.php`, `tests/test_env.php` | CLI boot + DB wiring (MySQL if configured, else SQLite twin). |
| `tools/build_sqlite_fixtures.php`, `tools/sqlite_schema.template.sql` | One-off generator for the SQLite twins (documented, not part of runtime). |

---

## 4. Execution record (what actually ran in this sandbox)

Environment: Debian 13, static PHP **8.4.1** CLI, MariaDB **10.4.34** started locally; project at `/home/user/GoTogether`.

| Step | Command | Result |
|---|---|---|
| Schema import (fresh DB) | PDO `exec` of `database/schema.sql` | **OK**, no errors |
| Seed import | PDO `exec` of `database/seed.sql` | **OK**, no errors |
| Row counts | `SELECT COUNT(*)` per table | users 10, drivers 4, vehicles 4, methods 2, fare 1, landmarks 6, rides 8, history 26, payments 8, ratings 5, complaints 4, alternatives 5, settings 5 — matches seed header |
| Generated columns | `SELECT ride_id,status,active_passenger_id,active_driver_id` | only non-terminal rides have active slots; terminal rides NULL (guard works as designed) |
| Smoke suite on **MySQL** | `php tests/run_smoke.php` | **16 passed, 0 failed** |
| Smoke suite on **SQLite twin** | same, with no `config/database.php` | **16 passed, 0 failed** (portability) |
| HTTP suite | built-in server + `php tests/http_smoke.php` | **9 passed, 0 failed** — `/` 200, `/health` JSON `db.ok:true` (driver=mysql), unknown page 404 HTML, unknown API 404 JSON |
| Error masking | temporary throwing route | 500 generic page; secret string **absent** from body, **present** in `storage/logs/app.log`; temp route removed afterwards (verified) |

### Test-by-test detail (all executed)

| ID | Test | Result |
|---|---|---|
| T1 | `Database::getInstance()` returns identical instance twice | PASS |
| T2a/b/c | Constructor private; `$instance` private; `new Database([])` throws | PASS |
| T3 | Two different models share one PDO object (= singleton PDO) | PASS |
| T4 | All 13 seeded tables match documented counts | PASS |
| T5 | Every seeded account verifies with `Demo@1234` (bcrypt) | PASS |
| T6 | Duplicate email rejected by DB (case-insensitive collation) | PASS |
| T7 | Second active ride for same passenger rejected (generated-column UNIQUE) | PASS |
| T8 | Second active ride for same driver rejected | PASS |
| T9 | Second active fare-settings row rejected | PASS |
| T10 | Payments only in `pending/simulated_paid/cancelled` | PASS |
| T11 | Completed rides carry no cancellation data | PASS |
| T12 | `settings.city_name = 'Badr City'`; all alternatives are `sample` | PASS |
| H1–H5 | Landing 200 + layout, `/health` JSON with live DB, 404 HTML, 404 JSON on `/api/*`, no script leakage | PASS |

**Not executed here (Apache-specific):** `.htaccess` rewrite/deny behaviour and the virtual-host layout — those are Windows/Apache concerns; §6 gives you the exact steps.

---

## 5. Design decisions made inside P1 (flagged for your awareness)

1. **Error bodies are always generic.** The first iteration (with debug=true) echoed exception messages; the 500-test proved a secret string could reach the page. I changed the handler so debug mode only increases log verbosity — response bodies never contain exception text. Re-tested: secret absent from body, present in log.
2. **`/health` development endpoint** exists for automated verification. It is **not** one of the 64 planned routes and does not serve users; it can be removed at P7 hardening without affecting anything (or kept — it exposes no secrets: app name, PHP version, DB "ok").
3. **CSRF guard is installed but dormant.** The router already calls `Csrf::guard()` on every POST; enforcement flips on in P2 when tokens are issued to forms/AJAX. Nothing in P1 accepts user input, so there is no gap.
4. **SQLite twins are test fixtures, not a second production path.** They exist only because this sandbox has no MySQL; the app always uses MySQL/MariaDB on XAMPP. The twins also gave the T7/T8/T9 constraints a second independent execution (via triggers), which strengthened confidence rather than replacing the MySQL run.
5. **`in_progress` is absent from seed data by design.** The demo accounts used across statuses would otherwise collide with the one-active-ride DB guard. `in_progress` is exercised by live tests in P4/P6.
6. **`transaction_reference` gets its own UNIQUE index** (planned `SIM-YYYY-NNNN` format may collide if naive); this is an index addition, not a format change.

---

## 6. Your XAMPP verification steps for P1 (not executed by me)

1. Copy the project to `C:\xampp\htdocs\GoTogether`.
2. Start Apache + MySQL in XAMPP.
3. In phpMyAdmin: **Import** `database/schema.sql` into a new database `gotogether`, then **Import** `database/seed.sql`.
   Expected: 14 tables; "0 errors"; row counts equal those in the seed header comment.
4. Copy `config/database.example.php` → `config/database.php` and confirm credentials (XAMPP defaults already match).
5. Recommended: add the virtual host (Phase A §15.1) so `DocumentRoot` = `.../GoTogether/public`. Fallback: open `http://localhost/GoTogether/`.
   Expected: the P1 status page shows **Database (Singleton): Connected · mysql**, timezone **Africa/Cairo**, routes R1 + /health.
6. Security spot-checks (fallback layout): request `http://localhost/GoTogether/config/database.php`, `.../database/seed.sql`, `.../tests/run_smoke.php` — each must return **403 Forbidden**. Under the vhost layout they return **404** (files physically outside the served root).
7. CLI (optional): `php tests/run_smoke.php` → expect `16 passed, 0 failed`. To run the HTTP suite: `php -S 127.0.0.1:8080 -t public public/index.php` then `php tests/http_smoke.php`.

If any expected result differs on your machine, report it and I will fix it before P2.

---

## 7. ERD amendment confirmed (correction 4)

`DRIVERS ||--o{ RIDE_DECLINES : "declines"` is part of the data model (FK `ride_declines.driver_id → drivers.driver_id`, UNIQUE `(ride_id, driver_id)`). The planning ERD diagram will carry the explicit relationship; the schema already enforces it. MariaDB **10.4** minimum is stated in the schema header and verified against 10.4.34 in §4.

---

## 8. Deletion policy (updated for R51 / R52)

| Entity | Hard delete? | Mechanism / rules |
|---|---|---|
| users | No | `account_status = suspended` |
| drivers | No | `approval_status = suspended` |
| **vehicles** | **Conditional (R51, new)** | Hard delete **only when no ride references the vehicle**; blocked otherwise with a clear message pointing to deactivation (R40 status change). Confirmation modal. |
| rides / payments / ratings / history / declines | No | status fields only; completed rides never cancellable |
| **complaints** | **Soft archive (R52, new)** | `is_archived = 1` (admin only); hidden from ops/admin lists, row kept, audit intact |
| fare_settings | No | versioned history |
| payment_methods | No | deactivate (seed-managed) |
| alternative_transport | Yes, when unreferenced | confirm modal |
| landmarks / settings | No | update only |

**Route count after corrections: 64 = 52 web routes (R1–R52) + 12 API routes (A1–A12).**

---

## 9. Carried into P2 (no action needed from you)

- Remove nothing else for throttling — the middleware list is now: `Auth`, `Guest`, `Role`, `Csrf` (4).
- `AuthController` keeps the generic "Invalid email or password" message (correction 1) and issues CSRF tokens (Csrf::enable()).
- R32/R33 will create the `drivers` row transactionally for `role='driver'` (correction 3).
- P2 will register routes R1–R7 + the four dashboards and switch CSRF enforcement on.

---

## 10. Stop point

P1 is complete, executed where executable, and documented. I am **not** starting P2. Files live under `GoTogether/` in the workspace; the P1 entry point is `public/index.php`.

Reply **"Continue to P2"** to proceed (authentication, roles, RBAC middleware, UI shell), or send corrections — I will apply them before P2 begins.
