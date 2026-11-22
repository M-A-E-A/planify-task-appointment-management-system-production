# TEMPO — Handover (Phase 5, slices 3–6)

- **Status:** living document — **delivered** (Phase 5 slices 3–6: sales package, handover closure, final handover acceptance prep, restore drill sign-off prep); delivered repo state also includes the Phase 4 chain through slice 15 and the frontend static-HTML conversion (no PHP/XAMPP required for the app). Rebranded to **Tempo** (2026-11-22) — name, indigo action colour, full-stack positioning, renamed frontend assets/identifiers; Motion (motion.dev) landing hero + auth entrance redesign delivered (2026-11-22).

## 1. What is delivered (this repo state)

- Backend: auth/tasks/insights/bookings/availability/notifications/admin/import/reminder/health/migrations.
- Frontend: i18n core + extracted strings + RTL foundation + FR completion + nav labels; static HTML entry points (`index.html`, `login.html`, `register.html`, `dashboard.html`) — no PHP/XAMPP required for the frontend.
- Infra: Docker (php-fpm + nginx), compose, runbook, migration runner, health endpoint.

## 2. Owner checklist before handover

- Live credentials (staging/prod): DB, admin user, tenant admin accounts.
- Domain / TLS / custom-domain wiring (Phase 4 remainder).
- SSO IdP details (Phase 1 open item).
- Backup & restore access (see `docs/RUNBOOK.md`).
- License decision (see `docs/DECISIONS.md` ADR-0002).

## 3. Acceptance for handover

- [x] Phase 5 content delivered (deploy foundation → ops → sales+handover → pen-test → handover closure).
- [ ] Final handover acceptance — **HUMAN SIGN-OFF REQUIRED** (owner) before go-live.
- [ ] Restore drill executed & sign-off — **HUMAN SIGN-OFF REQUIRED** (runbook §4; prep: `docs/RUNBOOK.md`, `docs/PEN-TEST.md`).
- [ ] Pen-test prep completed — checklist delivered in `docs/PEN-TEST.md`; live pen-test run pending.
