# PLANIFY — Production Phase Plan (brief §9/§13 mapping)

- **Audit:** `docs/AUDIT.md` (read before this plan; findings drive scope).
- **Status:** Phase 0 approved & closed; Phase 1 backend core delivered (slices 1–3); Phase 2 backend delivered (slices 1–3); Phase 3 backend delivered through slice 7; Phase 4 delivered through slice 15 (i18n/RTL/nav-labels/FR/branding/RTL-polish/analytics/export-deletion/API-security-headers/performance-indexes/load-test chain delivered; remaining: Phase-1 open items — SSO wiring, tenant-isolation enforcement tests, rate-limit); Phase 5 delivered through slice 6; **Phase 5 content complete — pending human acceptance (final handover, restore drill sign-off, pen-test live run)**.

## Phase map against this repository

> **2026-11-19:** Phase 0 delivered (audit, design kit v1, DB design, CI json guard, changelog) and **approved**. Moving to **Phase 1**.
> **2026-11-19 (later):** Phase 1 backend core delivered (migrations + DB layer + auth core + auth endpoints). Phase 2 backend delivered (pure-core port, task persistence, task endpoints, task ICS, focus stats). Phase 3 backend delivered through slice 7 (bookings/slots/capacity; availability; slot generation; notification center; admin stats; task import; reminder firing). Phase 4 delivered through slice 8 + registry pass (i18n core; task/focus/reminder/toast extraction; kanban status labels; greeting/booking/focus/zen/reminder UI copy; RTL foundation; nav label extraction; FR completion); **2026-11-21:** Phase 4 delivered through slice 15 (i18n/RTL/nav-labels/FR/branding/RTL-polish/analytics/export-deletion/API-security-headers/performance-indexes/load-test chain delivered). Phase 5 delivered through slice 6 (deploy; ops; sales+handover; pen-test; handover closure); pending human acceptance. Next: **final handover sign-off → Phase 5 close → handover**.

| Phase | Brief goal | Reality in repo (audit) | Plan delta |
|---|---|---|---|
| **0** | Audit, design kit, Docker, CI, test harness, DB design | Audit done; design tokens real in `planify.css` but no `docs/DESIGN-KIT.md`; no Docker; CI = syntax only; no test harness; no DB design doc. | Write `docs/DESIGN-KIT.md` from tokens; add real CI jobs; Docker Compose; migration runner design doc. **→ DELIVERED (design kit v1 + DB design + CI json job + audit) and APPROVED.** Docker + full design kit + test harness remain. |
| **1** | Tenants, accounts, roles, SSO, e-mail verify, reset, persistence for core entities | **Backend scaffolding is empty (0 B).** Nothing to port. | Greenfield backend slice: DB design (`docs/DATABASE.md`) → migrations → auth/tenant/role core → API. **→ Slices 1–3 delivered (core migration + DB layer; auth core; auth endpoints); Phase 1 backend core effectively complete pending SSO/tenant-isolation enforcement.** |
| **2** | Offline sync, reminders, calendar/ICS, focus + insights server-side | Core logic exists in `planify-core.js` (pure, unit-testable). Backend absent. | **→ Slice 1 delivered:** `services/Core.php` port of the pure core. **→ Slice 2 delivered:** task persistence + `GET /api/v1/tasks/list` + task write endpoints (offline sync write path). **→ Slice 3 delivered:** task ICS endpoint (`GET /api/v1/tasks/ics`) + focus stats endpoint (`GET /api/v1/insights/focus`). |
| **3** | Teacher bookings, notification center, admin console, CSV import | Booking/provider/slot logic is prototype-only (JS arrays, no server). | **→ Slice 1 delivered:** `slots` + `bookings` migrations, `BookingController` (capacity-checked create w/ `FOR UPDATE`, cancel). **→ Slice 2 delivered:** availability rules + exceptions backend. **→ Slice 3 delivered:** slot generation from weekly rules. **→ Slice 4 delivered:** notification center backend (notifications + prefs, list/mark-read endpoints). **→ Slice 5 delivered:** admin console backend (admin-gated per-tenant stats). **→ Slice 6 delivered:** CSV/JSON task import backend (`POST /api/v1/import/tasks`). **→ Slice 7 delivered:** server-side reminder firing (`POST /api/v1/notifications/remind`). Phase 3 backend complete pending admin user management + ops wiring. |
| **4** | i18n/RTL, branding/custom domains, analytics, export/deletion, hardening, performance, load test | i18n: none (all strings hard-coded in JS/HTML). | **→ Slice 1 delivered:** i18n core (`public/assets/js/i18n.js`) + EN baseline registry; string extraction in progress. **→ Slice 2 delivered:** task/focus/reminder/notification/insights/calendar toast + lifecycle strings wired via `PlanifyI18n.t(...)`; FR mirrored. **→ Slice 3 delivered:** remaining feedback strings wired + kanban status labels via `taskStatusLabel` (EN/FR); `node --check` passes. **→ Slice 4 delivered:** remaining UI copy wired (greeting, booking.nothingYet, focus.historyNote, zen.*, reminders.status*). **→ Slice 5 delivered:** RTL foundation (`ar` locale + `dir` sync + `[dir="rtl"]` CSS overrides). **→ Slice 6 delivered:** i18n registry key-completeness pass (all wired keys present in EN+FR); `node --check` green. **→ Slice 7 delivered:** nav label extraction via `PlanifyI18n.t(...)` map (sidebar nav items). **→ Slice 8 delivered:** FR completion pass (missing `common.*` strings added; EN↔FR parity check green). **→ Slice 9 delivered:** branding & custom-domain admin API (`GET/PUT /api/v1/admin/tenant`; `planify_tenant_by_id`; PUT body parsing). **→ Slice 10 delivered:** full RTL polish (logical properties + RTL override fixes: sidebar, main, toast, notif panel, booking-search, week calendar, events/accent bars, dateline/stat, settings/palette/auth/preview text-aligns, margins). **→ Slice 10 delivered:** full RTL polish (logical properties + RTL override fixes: sidebar, main, toast, notif panel, booking-search, week calendar, events/accent bars, dateline/stat, settings/palette/auth/preview text-aligns, margins). **→ Slice 11 delivered:** analytics backend (`admin_analytics` + `GET /api/v1/admin/analytics`). **→ Slice 12 delivered:** export/deletion (GDPR). **→ Slice 13 delivered:** API security headers. **→ Slice 14 delivered:** performance indexes (tenant-scoped `bookings`/`slots`). **→ Slice 15 delivered:** load-test prep (`scripts/load_test.sh`). Remaining: Phase-1 open items (SSO wiring, tenant-isolation enforcement tests, rate-limit). |
| **5** | Staging → prod, runbooks, restore drill, sales package, pen-test prep, handover | Nothing exists. | **→ Slice 1 delivered:** deployment foundation (Dockerfile, nginx conf, docker-compose, .env.example, storage). **→ Slice 2 delivered:** ops hardening (`scripts/migrate.php`, `GET /api/v1/health/ping`, `docs/RUNBOOK.md`). **→ Slice 3 delivered:** sales package + handover docs (`docs/SALES-PACKAGE.md`, `docs/HANDOVER.md`). **→ Slice 4 delivered:** pen-test preparation (`docs/PEN-TEST.md`). **→ Slice 5 delivered:** handover closure (`docs/HANDOVER.md`, `docs/SALES-PACKAGE.md`, `docs/RUNBOOK.md`). **→ Slice 6 delivered:** final handover acceptance prep + restore drill sign-off prep (`docs/HANDOVER.md`, `docs/RUNBOOK.md`, `docs/PEN-TEST.md`, `docs/SALES-PACKAGE.md`). Remaining: final handover acceptance (human sign-off), restore drill sign-off (human), pen-test live run. |

## Phase 0 — immediate next slice (post-approval)

1. `docs/DESIGN-KIT.md` — extract tokens/states/components from `planify.css` + FRONTEND.md into a formal design kit (including the truncated line 39).
2. `.github/workflows/ci.yml` → real jobs: JS syntax + unit + lint + build + (later) e2e/a11y. Wire `package.json` scripts.
3. Docker Compose (nginx+php-fpm) + Dockerfiles (absent).
4. `docs/DATABASE.md` skeleton + migration runner design (greenfield).
5. Decide licence (§8 of audit) — required before any third-party NOTICE work.

## Phase gates

- **Stop after Phase 0** → user approval → Phase 1.
- Per-slice flow: [DESIGN] → [FEEDBACK] design review → [DEV] tests+impl → [FEEDBACK] full review → fix loop (max 3) → merge on APPROVE → `CHANGELOG.md` update → short status.
- Phase 5 completion includes: sales package, runbooks, restore drill, pen-test prep, handover — **delivered (slices 1–6); pending human acceptance (final handover sign-off, restore drill sign-off, pen-test live run)** → Phase 5 close on human sign-off.

## Readiness scoreboard (audit → phase)

| Capability | Audit state | Phase that delivers it |
|---|---|---|
| Design tokens / component CSS | ✅ real | 0 (doc) · 4 (tokens freeze) |
| Pure logic (core) | ✅ real, JS | 2 (port + parity tests) |
| Backend / persistence / auth | ❌ empty scaffolds | 1 → 3 |
| Offline / service worker | ❌ none | 2 |
| Reminders / notifications | ⚠️ prototype (localStorage + Notification API) | 2, 3 |
| Booking engine | ❌ none | 3 |
| i18n / RTL | ❌ none | 4 |
| Admin / multi-tenant | ❌ none | 1, 3, 4 |
| Ops / deploy / docs / compliance | ❌ none | 0 → 5 |

---

*Hand-off: awaiting human approval of the audit + phase plan before any file is written or code is added.*
