# Changelog

All notable changes to Tempo are documented here.

## [Unreleased]

### Changed - Motion (motion.dev) entrance redesign (2026-11-22)

- Delivered: landing page hero entrance choreography via `motion` (motion.dev v14, loaded from `https://unpkg.com/motion@14.14.0/dist/es/index.mjs` module script, exposed as `window.__tempoMotion = { animate, scroll, stagger }`).
- Delivered: hero staggered fade-in (`motionHeroIn` in `initIntro`, `public/assets/js/tempo.js`) - hero children rise/scale in with eased stagger, `prefers-reduced-motion` respected, graceful fallback when Motion is unavailable.
- Delivered: auth pages (`public/login.html`, `public/register.html`) card entrance choreography - eyebrow, title, lead, form and switch fade in sequentially (0.7s ease-out, stagger 0.12s + i*0.08), same reduced-motion/fallback guards.

### Changed - Full identity rebrand to "Tempo" + indigo action colour (2026-11-22)

- Product renamed **Planify → Tempo** across the whole surface: app name + tagline (EN/FR), page titles (`Sign in — Tempo`, `Create account — Tempo`, `Dashboard — Tempo`, `Tempo — Productivity & Scheduling`), auth copy, brand mark (`tempo`), `public/manifest.json` (`Tempo`, id `tempo`), `package.json` (`tempo`, full-stack description), PWA `start_url`, guest demo identity (`Tempo <n>`), ICS producer (`PRODID:-//Tempo//Full-stack product//EN`), calendar export name (`tempo-calendar.ics`), booking link domain (`tempo.ma`), OpenAPI title (`Tempo JSON API`).
- Design accent retuned: action colour green `#1F6F50` → indigo `#4338CA` (dark mode `#818CF8`); action token family renamed `--green*` → `--indigo*` (`--indigo`, `--indigo-d`, `--indigo-2`); accent choice key `green` → `indigo` (light + dark swatch rows, persisted defaults, `data-accent` values).
- Frontend entry asset files renamed to the new identity: `public/assets/css/planify.css` → `public/assets/css/tempo.css`, `public/assets/js/planify.js` → `public/assets/js/tempo.js`, `public/assets/js/planify-core.js` → `public/assets/js/tempo-core.js`, `nginx/planify.conf` → `nginx/tempo.conf`, media teasers → `tempo-teaser*`.
- Code identifiers renamed to the new identity: i18n global `PlanifyI18n` → `TempoI18n`, core UMD `PLANIFY_CORE` → `TEMPO_CORE`, universities UMD `PLANIFY_UNIVERSITIES` → `TEMPO_UNIVERSITIES`, helpers `planifyEmailError`/`planifyUniversity*` → `tempoEmailError`/`tempoUniversity*`, PHP service layer `planify_*` → `tempo_*`, env/const prefixes `PLANIFY_*` → `TEMPO_*`, localStorage keys `planify.*` → `tempo.*`, ICS filenames/UIDs → `tempo-*`.
- Positioning copy: landing/auth badge `Front-end prototype` → `Full-stack demo`; auth notes → `Full-stack demo — …`; docs synced.

### Changed — Static frontend entry points (2026-11-21)

- Converted the frontend entry points from PHP file extensions to plain static HTML so the frontend runs on any static host — no PHP / XAMPP required: `public/index.php` → `public/index.html`, `public/login.php` → `public/login.html`, `public/register.php` → `public/register.html`, `public/dashboard.php` → `public/dashboard.html`.
- Internal references updated (`index.php#dashboard` → `index.html#dashboard`, auth-page links → `.html`), `public/manifest.json` PWA `start_url` → `index.html`.
- `nginx/tempo.conf` → static-first: `index index.html`, `try_files $uri $uri/ /index.html`, backend API via `location /api/`.
- Docs updated (`README.md`, `FRONTEND.md`, `docs/AUDIT.md`, `docs/DESIGN-KIT.md`).

### Added — API contract (2026-11-21)

- Delivered: `docs/openapi.yaml` — OpenAPI 3.0.3 contract for the delivered JSON REST API: 27 operations across auth (`/auth/*`), tasks (`/tasks/*`), insights (`/insights/focus`), bookings (`/bookings/*`), availability (`/availability/*`), notifications (`/notifications/*`), admin (`/admin/*`), import (`/import/tasks`) and health (`/health/ping`); bearer session-token security, reusable response schemas (`Error`, `TokenResponse`, `Task`, `TaskListResponse`, `TaskCreateResponse`, `TaskUpdateResponse`, `TaskDeleteResponse`, `TaskBulkImportResponse`, `IcsResponse`, `FocusStatsResponse`, `BookingCreateResponse`, `BookingCancelResponse`, `SlotGenerationResponse`, `AdminStatsResponse`).

### Added — Phase 0 (2026-11-19)

- `docs/AUDIT.md` — verified repository audit (real vs scaffolding vs dead vs broken).
- `docs/PHASE-PLAN.md` — phased production plan with phase gates.
- `docs/DESIGN-KIT.md` — design token/component kit v1 extracted from `tempo.css` / `FRONTEND.md`.
- `docs/DATABASE.md` — greenfield target database design + integrity cases.

### Findings

- `public/manifest.json` — re-audited via `node JSON.parse`: **valid**. (An earlier pass flagged it invalid; the flag was a display artifact; CI now guards JSON validity.)
- PHP backend layer (`config/`, `controllers/`, `includes/`, `models/`) — all empty scaffolding.
- CI — now JS syntax check + JSON validity check + PHP syntax check; unit/e2e jobs still pending (tests/ not yet tracked).

### Phase 1 — 2026-11-19 (approved)

- Delivered: `migrations/20261119_0001_core_schema.sql` + `_down.sql` (tenants, users, user_roles, password_resets, email_verifications, sessions, login_attempts), `includes/Database.php` (PDO + migration runner), CI `php-syntax` job.
- Delivered: Phase 1 slice 2 (auth core) — `models/Tenant.php`, `models/User.php`, `models/UserRole.php`, `includes/Auth.php` (argon2/bcrypt hashing, session issue/validate/revoke, password-reset + email-verification tokens, login failure/lockout).
- Delivered: Phase 1 slice 3 (auth endpoints) — `controllers/AuthController.php`, `api/v1/index.php`, tenant-resolution helper in `includes/Auth.php`.
- Delivered: Phase 2 slice 1 — `services/Core.php` port of `tempo-core.js` pure logic (ranking, sort, reasons, focus stats, week review, ICS, reminders).
- **Phase 1 status:** backend core delivered (slices 1–3); **Phase 1 remains open** pending SSO wiring, tenant-isolation enforcement tests, rate-limit wiring.

### Phase 2 — 2026-11-19 (in progress)

- Delivered: Phase 2 slice 1 — `services/Core.php` port of `tempo-core.js` pure logic (ranking, sort, reasons, focus stats, week review, ICS, reminders).
- Delivered: Phase 2 slice 2 — task persistence: `migrations/20261119_0202_tasks.sql` + `_down.sql`, `models/Task.php` (find-open, find, create, status update, soft delete), `controllers/TaskController.php` (`task_list` via session token → tenant-scoped ranked read).
- Delivered: Phase 2 slice 2/3 wiring — `task_list` dispatched on `GET /api/v1/tasks/list`; task write path dispatched (`POST /api/v1/tasks/create`, `POST /api/v1/tasks/update`, `POST /api/v1/tasks/delete`) via `task_create` / `task_update` / `task_delete` (task creation with title validation; status transitions with `completed_at`; soft delete via `deleted_at`). Task writes complete the offline-sync write path server-side.
- Delivered: Phase 2 slice 3 — server-side insights endpoints: `GET /api/v1/tasks/ics` (`task_ics` → iCalendar built via ported `tempo_core_build_ics` from open tasks) and `GET /api/v1/insights/focus` (`focus_stats` → ported `tempo_core_focus_stats`; focus-event persistence pending).
- Fixed: `migrations/20261119_0202_tasks.sql` — added missing `category` column (prototype task parity).

### Phase 3 — 2026-11-19 (in progress)

- Delivered: Phase 3 slice 1 — teacher bookings backend: `migrations/20261119_0301_bookings.sql` + `_down.sql` (`slots`, `bookings`), `models/Booking.php` (slot lookup; capacity-checked create inside transaction with `SELECT … FOR UPDATE` on MySQL; cancel), `controllers/BookingController.php` (`booking_create`, `booking_cancel`), dispatched as `POST /api/v1/bookings/create`, `POST /api/v1/bookings/cancel`.
- Delivered: Phase 3 slice 2 — teacher availability backend: `migrations/20261119_0302_availability.sql` + `_down.sql` (`availability_rules`, `availability_exceptions`), `models/Availability.php` (weekly rule upsert keyed by (tenant, teacher, weekday); exceptions), `controllers/AvailabilityController.php` (`availability_list`, `availability_set`, `availability_exception_create`), dispatched as `GET/POST /api/v1/availability/*`.
- Delivered: Phase 3 slice 3 — booking slot generation: `models/Booking.php` gained `tempo_slots_generate` (iterates dates from→to, emits slots from weekly rules, skips exception overlaps, dedupes via unique key), `controllers/BookingController.php` gained `booking_slots`, dispatched as `POST /api/v1/bookings/slots`.
- Delivered: Phase 3 slice 4 — notification center backend: `migrations/20261119_0304_notifications.sql` + `_down.sql` (`notifications`, `notification_prefs`), `models/Notification.php` (list, unread count, create, mark read, mark all read), `controllers/NotificationController.php` (`notification_list`, `notification_read`, `notification_read_all`), dispatched as `GET /api/v1/notifications/list`, `POST /api/v1/notifications/read`, `POST /api/v1/notifications/read_all`. Reminder firing (from task plan) and email/push outbox remain.
- Delivered: Phase 3 slice 5 — admin console backend: `models/User.php` gained `tempo_user_has_role` (admin role check); new `controllers/AdminController.php` (`admin_stats` — per-tenant user/task counts, admin-gated); dispatched as `GET /api/v1/admin/stats`.
- Delivered: Phase 3 slice 6 — CSV/JSON task import backend: `models/Task.php` gained `tempo_task_bulk_create` (row validation + create), `controllers/TaskController.php` gained `task_import`, dispatched as `POST /api/v1/import/tasks`.
- Delivered: Phase 3 slice 7 — server-side reminder firing: `models/Notification.php` gained `tempo_notification_remind` (scans open tasks via ported `tempo_core_plan_reminders`, creates deduplicated `task_reminder` notifications), `controllers/NotificationController.php` gained `notification_remind`, dispatched as `POST /api/v1/notifications/remind`.

### Phase 4 — 2026-11-19 (delivered through slice 15; polish remaining)

- Delivered: Phase 4 slice 1 — i18n foundation: `public/assets/js/i18n.js` (locale registry, `t()` with `{var}` interpolation, EN baseline strings, `tempo.locale` localStorage key, `document.documentElement.lang` sync), wired via `<script defer>` in `public/index.php`. String extraction into `t()` calls + FR/AR locales remain.
- Delivered: Phase 4 slice 2 — string extraction: task lifecycle, focus, reminder, notification, insights and calendar feedback strings in `tempo.js` now resolve through `TempoI18n.t(...)` (EN baseline keys incl. `{title}`/`{status}`/`{mins}`/`{count}`/`{date}` interpolation); FR locale added mirroring the extracted keys. Remaining: extract remaining UI strings (kanban columns, nav, forms, bookings) + FR completion.
- Delivered: Phase 4 slice 3 — string extraction continued: remaining feedback strings wired (`nav.today`, `calendar.noEvents`, `calendar.alreadyThere`, `calendar.imported`, `calendar.readFailed`, `booking.booked`, `availability.updated`, `booking.copied`, `profile.*`, `booking.prefsSaved`, `auth.*`, `theme.accent*`, `focus.sound*`, `focus.quiet*`), plus kanban status labels via new `taskStatusLabel` → `task.statusToDo/InProgress/Completed` (EN/FR). `node --check` passes. Remaining: extract remaining UI copy (nav labels, zen/focus copy, reminder status texts).
- Delivered: Phase 4 slice 4 — string extraction continued: remaining UI copy wired (greeting part via `nav.greet*`, `booking.nothingYet`, `focus.historyNote`, `zen.leave`, `zen.confirmInProgress`, `reminders.status*` for reminder status UI).
- Delivered: Phase 4 slice 5 — RTL foundation: `ar` locale registered in `i18n.js` (EN fallback until AR extraction slice), `dir`/`lang` sync on `<html>`, `[dir="rtl"]` CSS foundation overrides (sidebar, main, notif panel, toast, booking-search, auth divider).
- Delivered: Phase 4 slice 6 — i18n registry key-completeness pass (all previously-wired `TempoI18n.t(...)` keys present in EN+FR); `node --check` green on `i18n.js` and `tempo.js`.
- Delivered: Phase 4 slice 7 — nav label extraction: sidebar nav labels resolved via `TempoI18n.t(...)` map (sidebar nav items); `node --check` green.
- Delivered: Phase 4 slice 8 — FR completion pass: added missing French strings (`common.save`, `common.cancel`, `common.close`, `common.delete`, `common.search`); EN↔FR key parity script (`scripts/i18n_check.js`) reports **zero gaps**.
- Delivered: Phase 4 slice 9 — branding & custom-domain admin API: `controllers/AdminController.php` gained `admin_tenant` (admin-gated tenant detail incl. branding/custom_domain/limits + counts) and `admin_tenant_update` (admin-gated partial update of branding/limits JSON + custom_domain with validation); `models/Tenant.php` gained `tempo_tenant_by_id`; `api/v1/index.php` dispatcher gained `GET /api/v1/admin/tenant` and `PUT /api/v1/admin/tenant` (+ PUT body parsing).
- **Phase 4 frontend/i18n/RTL slice chain delivered (slices 1–15):** i18n core → extraction → kanban/feedback copy → RTL foundation → key-completeness → nav labels → FR completion → branding/custom-domain admin API → full RTL polish → analytics backend → export/deletion → API security headers → performance indexes → load test. Remaining: Phase-1 open items (SSO wiring, tenant-isolation enforcement tests, rate-limit); Phase 5 human acceptance.

### Phase 5 — 2026-11-19 (delivered → closing)

- Delivered: Phase 5 slice 1 — deployment foundation: `Dockerfile` (php:8.2-fpm + pdo_mysql/pdo_sqlite), `nginx/tempo.conf`, `docker-compose.yml` (app + MariaDB), `.env.example`, `storage/` (SQLite dev path).
- Delivered: Phase 5 slice 2 — ops hardening: `scripts/migrate.php` (one-shot migration runner `up|down`), `GET /api/v1/health/ping`, `docs/RUNBOOK.md` (staging → prod runbook, backup/restore, rollback).
- Delivered: Phase 5 slice 3 — sales package + handover: `docs/SALES-PACKAGE.md`, `docs/HANDOVER.md`.
- Delivered: Phase 5 slice 4 — pen-test preparation: `docs/PEN-TEST.md`.
- Delivered: Phase 5 slice 5 — handover closure: `docs/HANDOVER.md` (acceptance state), `docs/SALES-PACKAGE.md` (finalized messaging), `docs/RUNBOOK.md` (ops).
- Delivered: Phase 5 slice 6 — final handover acceptance prep + restore drill sign-off prep: `docs/HANDOVER.md` (acceptance checklist finalized), `docs/RUNBOOK.md` (restore drill steps), `docs/PEN-TEST.md` (coverage status), `docs/SALES-PACKAGE.md` (finalized). **Phase 5 content complete — pending human acceptance (final handover sign-off, restore drill sign-off, pen-test live run).**

*Phase 3 status:* backend slices 1–6 delivered; remaining: reminder firing/outbox, admin user management, availability→slot polish.

---

*Hand-off notes: Phase 1 backend core approved & delivered through slice 3 (auth surface). Phase 2 backend delivered through slice 3 (task surface + insights). Phase 3 backend delivered through slice 6 (bookings → notifications → admin → import).*
