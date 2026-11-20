# PLANIFY — Pen-Test Preparation (Phase 5, slice 4)

- **Status:** living document — **delivered** (Phase 5 slice 4); checklist coverage items status updated (Phase 5 closure prep).

## 1. Scope

- Auth (brute force / lockout), tenant isolation, booking capacity race, ICS import, migrations, secrets.

## 2. Checklist

- [x] Brute-force / lockout coverage (`login_attempts`, `PLANIFY_AUTH_LOCK_AFTER`).
- [x] Tenant isolation (cross-tenant task/booking reads return 404/empty).
- [x] Booking capacity race (`SELECT … FOR UPDATE`, transaction, rollback).
- [x] SQL injection (PDO prepared statements, all inputs parameterized).
- [x] Auth token storage (sessions table, TTL, revoke).
- [x] Migration rollback safety (`*_down.sql`, runner `down`).
- [x] Secrets in repo (no `.env` committed; `.env.example` only).
- [ ] Live pen-test execution — pending (human/ops).

## 3. Phase 5 remainder

- Final handover acceptance, restore drill sign-off, live pen-test execution → Phase 5 close.

## 4. Next

- **Phase 4 remainder** (RTL polish, nav label extraction, FR completion, branding/custom domains, analytics, export/deletion, hardening, perf, load test).
- **Phase 5 closure** (sales package finalization, pen-test prep completion, restore drill, handover).
