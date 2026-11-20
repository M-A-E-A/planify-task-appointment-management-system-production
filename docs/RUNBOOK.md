# PLANIFY — Runbook (Phase 5, slices 2–6)

- **Audience:** [DEV] / on-call engineer. **Status:** living document — **delivered** (Phase 5 slice 2); closure prep (Phase 5 slice 6).

## 1. Overview

- App runtime: PHP 8.2 FPM behind nginx (Docker). DB: MariaDB 11 (production) / SQLite (local dev).
- Migrations: `scripts/migrate.php up|down` (runs `migrations/*.sql` + `_down` pairs via `includes/Database.php`).
- Health: `GET /api/v1/health/ping`.

## 2. Staging deploy

1. `docker compose up -d --build db app` (or `docker compose up -d --build`).
2. Wait for db healthcheck; run migrations once:
   `docker compose exec app php scripts/migrate.php up`
3. Verify: `curl -f http://localhost:8080/api/v1/health/ping` → `{"status":"ok","env":"production"}`.
4. Smoke: open `http://localhost:8080`, load landing/auth/task surfaces.

## 3. Production deploy

1. Pull image/build; stop old stack: `docker compose down`.
2. Backup DB (see §4) before applying migrations.
3. `docker compose up -d --build app db`.
4. `docker compose exec app php scripts/migrate.php up`.
5. Verify health + smoke.

## 4. Backup & restore

- MariaDB: `docker compose exec db mysqldump -u root -p"$MARIADB_ROOT_PASSWORD" planify > planify-backup-$(date +%F).sql` (or volume snapshot of `db_data`).
- SQLite (dev/local): copy `storage/planify.db`.
- Restore: stop stack → restore DB volume/file → `php scripts/migrate.php up` → verify.

### Restore drill (Phase 5 closure prep)

- Drill target: staging stack (`docker compose up -d db app`).
- Steps: deploy → backup → `docker compose down` → restore DB file/volume from backup → `php scripts/migrate.php up` → verify health + smoke.
- **Sign-off:** pending human acceptance (see `docs/HANDOVER.md`).

## 5. Rollback

1. `docker compose down`.
2. Restore DB from backup (§4).
3. `docker compose up -d app db` (previous image tag if needed).

## 6. Phase 5 remainder

- Final handover acceptance (see `docs/HANDOVER.md`).
