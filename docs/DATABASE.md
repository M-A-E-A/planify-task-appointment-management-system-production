# PLANIFY — Database Design (v0, greenfield target)

- **Author:** [DEV] · **Status:** target design for Phase 1 · **Date:** 2026-11-19
- **Baseline:** prototype entity names in `public/assets/js/planify.js` (tasks, providers, availability, meetings) — backend layer is still empty scaffolding (`models/`).

## 1. Design principles (per production brief §6)

- Internal BIGINT PK + public ULID column on URL/API-facing tables.
- Every tenant-owned table: `tenant_id NOT NULL`, indexed, included in composite uniques.
- UTC datetimes + user timezone stored separately; recurring items store rule + tz (no expansion copies).
- Durations as integer minutes; enums via CHECK/lookup tables; FKs with explicit `ON DELETE`.
- Soft delete (`deleted_at`) for tasks/events/bookings; hard delete via account deletion + retention jobs.

## 2. Aggregate roots (target ER groups)

1. **TENANCY** — `tenants`, `tenant_domains`, `tenant_sso_configs`, `feature_flags`.
2. **IDENTITY** — `users`, `user_roles`, `oauth_identities`, `mfa_methods`, `recovery_codes`, `sessions`, `password_resets`, `email_verifications`, `login_attempts`, `devices`, `push_subscriptions`.
3. **ACADEMIC** — `faculties`, `programs`, `courses`, `course_enrollments`, `groups`.
4. **PLANNING** — `tasks`, `subtasks`, `tags`, `task_tags`, `projects`, `recurrence_rules`, `attachments`, `comments`.
5. **CALENDAR** — `events`, `ics_feeds`, `imports`.
6. **BOOKING** — `availability_rules`, `availability_exceptions`, `slots`, `bookings`, `booking_events`.
7. **FOCUS** — `focus_sessions`, `insights_daily`.
8. **COMMS** — `reminders`, `notifications`, `notification_prefs`, `email_outbox`, `jobs`, `job_failures`.
9. **GOVERNANCE** — `audit_log`, `consents`, `data_exports`, `deletion_requests`, `usage_metering`, `settings`.

## 3. Hard integrity cases (design-level, from brief §6)

- Booking: slot capacity checked inside a transaction with row locking (`SELECT … FOR UPDATE`).
- Reminders fire once: UNIQUE constraint on (event/task, remind_at, channel) + idempotent worker.
- ICS import idempotent via `ics_uid` + file hash.

## 4. Out of scope for Phase 1 (explicitly deferred)

Payments/billing, native apps, AI features, video calls (brief §9).

## 5. Next step (Phase 1)

Migrations authored against SQLite (dev) + MySQL/MariaDB (prod) in CI; seeds rebuild the demo workspace + 7 seed tenants (EMSI, UM5, UCA, UAE, USMBA, H2C, UIT) with domain rules moved from `universities.js`.

---

*Hand-off: [FEEDBACK] to review the integrity cases and table ownership before migrations are written.*
