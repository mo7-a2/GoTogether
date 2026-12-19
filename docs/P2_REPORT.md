# GoTogether — P2 Delivery Report (Authentication, Roles, UI Shell)

**Phase:** B · **Step P2 of 7** · **Status:** delivered, executed, awaiting review
**Preceded by:** P1 + the four pre-P2 corrections (§1)

---

## 1. Pre-P2 corrections — applied and verified

| # | Correction | Implementation | Verification |
|---|---|---|---|
| **1** | Fallback layout bug | `Request::detectPath()` now derives the base folder from `SCRIPT_NAME` and strips it from `REQUEST_URI`; new `detectBase()` supports `/GoTogether/public/index.php → /GoTogether` and the vhost (`/index.php → ''`). `ErrorHandler` and `Request::isApi()`/`Csrf` use the same base-aware path. Root `.htaccess` now serves real files first, maps `/assets/`→`public/assets/` and `/uploads/`→`public/uploads/`, then falls back to the front controller. New `url()` / `asset()` helpers make every generated link base-aware. | **`tests/path_test.php` 10/10 PASS**; live fallback simulation: `GET /GoTogether/` → **200** with real landing content, `GET /GoTogether/login` → **200** with CSRF token, `GET /GoTogether/assets/css/app.css` → **200** served, `GET /GoTogether/api/none` → base-aware **JSON 404**, `GET /GoTogether/config/database.php` → **403**. |
| **2** | Delete `storage/logs/app.log` | File deleted; `.gitignore` already excludes `storage/logs/*` and keeps `.gitkeep`. Logs regenerated only at runtime. | Directory now contains only `.gitkeep`. |
| **3** | `status.php` references a non-existent test | The P1 status page was anyway superseded by the real landing page; the temporary view still exists for reference and now cites only `tests/run_smoke.php` and `tests/http_smoke.php` (both real). | No stale references remain. |
| **4** | ERD relationship | `DRIVERS \|\|--o{ RIDE_DECLINES : "declines"` added to the Mermaid ERD in `docs/PHASE_A_PLANNING_v2.1.md` (line 415). | Confirmed by grep; relationship was already enforced by FK + UNIQUE in the schema. |

**Also fixed during P2 work:** a test-expectation drift (`http_smoke.php` still expected the P1 temporary page) and order-dependence in `run_smoke.php` (user counts now check *seeded addresses* rather than a raw count, so the auth suite can run before or after it).

---

## 2. What P2 delivers

### 2.1 Authentication (grading criterion 1 — 2 marks)
- **Registration (R5/R6)**: passengers only; `role` is forced server-side, a forged `role=admin` field is ignored (test A10). Validation: name 3–120, valid email ≤190, phone `+?[0-9]{8,15}`, password ≥8 with confirmation match. Duplicate email (case-insensitive via collation) and duplicate phone rejected with field errors.
- **Login (R3/R4)**: `password_verify()` only; **generic** "Invalid email or password" (no account enumeration — and, per your correction, **no throttling**); suspended accounts blocked with a distinct message; session ID and CSRF token rotated on success; identity stored in session **only** (`user_id`, `role`, `full_name`); redirect-back to the originally requested URL.
- **Logout (R7)**: POST + CSRF required; session data cleared and ID regenerated; flash confirmation on the login page.

### 2.2 Authorization & roles (criterion 2 — 2 marks)
- Four roles with four dashboards: `/passenger/dashboard` (R8), `/driver/dashboard` (R16), `/operations/dashboard` (R24), `/admin/dashboard` (R30).
- **Middleware stack:** `AuthMiddleware` (login required; API → 401 JSON), `GuestMiddleware` (login/register guests only; authenticated users bounce to their own dashboard), `RoleMiddleware` (route-level role allow-list, supports `'admin'` or `('operations','admin')`; HTML → 403 page, API → 403 JSON), `CsrfMiddleware` (installable per route; all POSTs are centrally guarded).
- The 403 page explicitly states the check is **server-side**. Identity is never read from request data.

### 2.3 UI shell (grading criterion 8 groundwork)
- **Bootstrap 5.3.3 bundled locally** (`public/assets/vendor/bootstrap/`) — the app runs fully offline during the exam, no CDN.
- `app.css` design system: navy/teal mobility identity, stat cards, status badges (one class per ride status, reused in later phases), sidebar dashboard shell (responsive at <820 px), auth split layout, demo-notice styling.
- Layouts: `app` (public/landing/errors), `auth` (split panel), `dashboard` (role-aware sidebar; menu items appear only for that role, with server-side protection regardless).
- Views: landing (R1, city from settings — **Badr City**), login, register, four dashboards with **live database counters** (passenger ride counts, driver profile/queue/rating, operations status table, admin roles/revenue/approvals), and 403/404/419/500.

### 2.4 Supporting framework additions
- `Validator` (required/email/min/max/in/matches/phone/regex), `Session::flash`/`pullFlash`/`setOld`/`pullOld`/`setErrors`/`pullErrors`, `Controller::view()` enriches every view with `flash`/auth data, base-aware `url()`/`asset()`.
- Models delivered with real queries: `User`, `Setting`, `Ride` (dashboard aggregates + pending-queue size excluding declines), `Driver`, `Payment` (simulated revenue), `Complaint` (open, non-archived).

### 2.5 Files added/changed in P2

```
app/Core/Request.php          base-aware path (rewritten)
app/Core/bootstrap.php        url()/asset() helpers
app/Core/Session.php          flash/old/errors + headers-sent guard
app/Core/Validator.php        NEW
app/Core/Controller.php       view() enrichment
app/Core/Router.php           middleware-with-args, auth-then-CSRF order
app/Core/App.php              Csrf::enable()
app/Core/ErrorHandler.php     base-aware API detection
app/Core/Csrf.php             comment: base-aware via isApi()
app/Middleware/               Auth, Guest, Role, Csrf (NEW)
app/Controllers/              AuthController (NEW), Home (real landing), Passenger, Driver,
                              Operations, Admin (NEW dashboards), 
app/Models/                   User, Setting, Ride, Driver, Payment, Complaint (NEW)
app/Views/                    auth login+register, layouts app/auth/dashboard,
                              public/home, four dashboards, errors 403
routes/web.php                R1–R8, R16, R24, R30, R7 with middleware
public/assets/                css/app.css, vendor/bootstrap (5.3.3 local)
tests/path_test.php           NEW layout tests
tests/http_auth_test.php      NEW 28-assertion auth/RBAC suite
```

---

## 3. Execution record — actually run in this sandbox

Server: MariaDB 10.4.34 (P1 install) + static PHP 8.4.1; app served via `php -S`.

| Suite | Scope | Result |
|---|---|---|
| `tests/run_smoke.php` | Singleton, constraints, seed integrity (order-independent since P2) | **17 passed, 0 failed** |
| `tests/path_test.php` | vhost vs fallback path/base handling, base-aware API detection | **10 passed, 0 failed** |
| `tests/http_smoke.php` | Landing 200, `/health` JSON (db driver=mysql), 404 HTML/JSON | **9 passed, 0 failed** |
| `tests/http_auth_test.php` | **28 assertions** (A1–A12c) | **28 passed, 0 failed** |

Key executed behaviours: wrong password → generic message; valid logins for **passenger, driver, admin** land on their own dashboards; passenger probing `/admin`, `/driver`, `/operations` → **403** on all three; guest on protected page → redirect to `/login`; suspended account refused; POST without token → **419**; registration succeeds and duplicate email is refused; **`role=admin` in the registration form is ignored** (lands as passenger); logout clears the session (subsequent protected request redirects).

Fallback-layout simulation (same code, `/GoTogether/` prefix): home 200, login 200 + token, CSS asset 200 under the prefixed URL, JSON 404 for unknown API, 403 for `config/database.php`.

**Not executed here (Apache-specific):** actual XAMPP `.htaccess` rewriting/vhost behaviour. The `.htaccess` rules and a manual checklist are provided in §4.

---

## 4. Your XAMPP verification steps for P2 (not executed by me)

1. Import the P1 `schema.sql` + `seed.sql` (no schema change in P2).
2. **Recommended vhost layout:** open `http://gotogether.local/` → landing page shows **Badr City**.
   **Fallback layout:** open `http://localhost/GoTogether/` → same landing page. If you still see 404, confirm `mod_rewrite` is enabled and `AllowOverride All` is set for `htdocs`.
3. Click **Create account**, register a passenger (e.g. `you@demo.local` / `Passw0rd!`). Expect redirect to sign-in + "Account created".
4. Try registering the **same email** again → "An account with this email already exists."
5. Sign in as `passenger@demo.local` / `Demo@1234` → passenger dashboard with counts (Total 3, Active 1 …) sourced from the seed.
6. While signed in as passenger, open `http://<base>/admin/dashboard` → **403 Access denied**.
7. Sign out (button in top bar). Open `http://<base>/passenger/dashboard` → redirected to sign-in.
8. Sign in as `suspended@demo.local` / `Demo@1234` → refused with "suspended" message.
9. Sign in as `admin@demo.local` → admin dashboard shows "SIMULATED" revenue label. Repeat for `driver2@demo.local`.
10. (Optional CLI) `php tests/run_smoke.php`, `php tests/path_test.php`; with `php -S 127.0.0.1:8080 -t public public/index.php` also `php tests/http_smoke.php` and `php tests/http_auth_test.php`.

---

## 5. Notes & decisions in P2

1. **No throttling anywhere** (your correction) — `LoginThrottleMiddleware` does not exist; there is no counter table; the middleware chain is exactly Auth, Guest, Role, Csrf.
2. **`/health` remains a development aid** (not one of the 64 planned routes); it now also reports the detected deployment base, which helped verify the fallback fix.
3. **Cosmetic vs enforced UI:** sidebar/button visibility is convenience; every route's role list is enforced in the router/middleware, and tests prove it with direct URL/HTTP probes.
4. **Landing page degrades gracefully** if the DB is unavailable (it logs and shows defaults instead of failing).
5. **Test suites are order-independent** — verified by running auth (which registers users) *then* smoke in the same DB.

---

## 6. Stop point

P2 is complete and executed. Next phase **P3 — Booking, fare estimate, payments & passenger cancellation (C1)** will deliver: `FareCalculator`, the fare-estimate endpoint (A1), asynchronous booking (A3), passenger ride pages + cancellation (R12, path C1 only), and the corresponding view/JS work.

Reply **"Continue to P3"** to proceed, or send corrections — I will apply them before P3 begins.
