# PLANIFY — Production Audit (v0)

- **Repo:** https://github.com/Gusnam/Planify-Task-Appointment-Management-System
- **Commit audited:** `db13df9` — `main` (`Teaser: swap the 45 s film for the new 33 s pure-text caret cut`)
- **Auditor:** [DEV] · **Date:** 2026-11-19 · **Method:** full read of docs + all source, no assumptions.

## 1. Bottom line

The repository is a **front-end-only prototype**. The entire PHP backend layer
(`config/`, `controllers/`, `includes/`, `models/`) is **empty scaffolding**, the
database layer is absent, and there is no persistence server-side. The product logic
that exists — task ranking, focus stats, ICS, reminders, university e-mail rules — lives
in ~140 KB of vanilla JS/CSS and is genuinely implemented. The production brief's Phase 0
(backend, persistence, migrations, Docker, CI, test harness) has essentially **nothing to
build on yet** beyond the prototype itself.

## 2. What is real (verified by reading)

| Path | Verdict |
|---|---|
| `public/index.html` (50,180 B) | **Real.** Intro/landing + app shell + 7 hash-routed pages + task/slot/shortcuts/focus/palette modals + zen overlay. Single-page app, no fetch calls. |
| `public/assets/js/planify-core.js` (14,816 B, 306 lines) | **Real.** Pure logic UMD (`window.PLANIFY_CORE` + `module.exports`): dates, sort/rank, focus stats, week review, quiet hours, recurring copy, ICS build/parse, reminders. |
| `public/assets/js/universities.js` (6,121 B, 114 lines) | **Real.** 7 Moroccan institutions, e-mail validators via `planifyEmailError`/`planifyUniversityHint`/`planifyUniversityOptions`. |
| `public/assets/js/planify.js` (96,412 B, 1,879 lines) | **Real.** UI wiring: dashboard metrics/agenda/notifications, kanban + list, calendar month/week, ICS import/export, booking, availability, settings, sounds, quiet hours, timer, zen, palette, shortcuts, intro. |
| `public/assets/css/planify.css` (82,435 B, 1,660 lines) | **Real.** Design tokens, light/dark, accents, glass, print, responsive, reduced motion, all component styles. |
| `public/login.html` / `public/register.html` / `public/dashboard.html` | **Real-ish.** Auth screens + redirect stub. Marked "Front-end prototype — no backend yet". SSO buttons are prototype stubs (jump to `#dashboard`). |
| `public/manifest.json` | **Valid JSON** — re-verified with `node -e JSON.parse` (807 B, parses OK). An earlier display read was misleading; CI now guards JSON validity going forward. |
| `media/` | **Real.** 10 gallery PNGs + teaser GIF/MP4/PNG. |
| `package.json` | Real; declares `"license": "MIT"`, test scripts pointing at gitignored `tests/`. |
| `.github/workflows/ci.yml` | Real but **only** a JS syntax check job. |

## 3. Verified empty scaffolding (0 bytes) — backend layer

All of the following exist as **empty files**: no code at all.

- `config/database.php`
- `controllers/AuthController.php`, `TaskController.php`, `UserController.php`, `AppointmentController.php`, `AvailabilityController.php`
- `includes/auth.php`, `includes/header.php`, `includes/navbar.php`, `includes/footer.php`
- `models/User.php`, `models/Task.php`, `models/Category.php`, `models/Appointment.php`, `models/AvailabilitySlot.php`

Conclusion: the PHP backend is scaffolding only. Nothing is served, routed, or
persisted. The README now states the frontend is plain static HTML/CSS/JS (no PHP required) and the PHP backend (JSON API + migrations) is the separate runtime — the backend deliverables (MVC-lite, PDO, migrations, seeds, API) have no existing code to extend, greenfield.

## 4. Verified dead / orphaned files

- `public/assets/css/style.css` (0 B), `public/assets/css/dashboard.css` (0 B), `public/assets/css/calendar.css` (0 B) — unreferenced (grep over repo returned no matches).
- `public/assets/js/main.js` (0 B), `public/assets/js/tasks.js` (0 B), `public/assets/js/calendar.js` (0 B) — unreferenced, 0 bytes.

These sit next to live assets with confusingly similar names; keep or delete only after approval.

## 5. Verified gaps vs. the production brief

1. **Persistence / multi-tenancy / auth / roles / SSO:** not started. Phase 1 of the brief has no foundation to port onto yet.
2. **CI:** only JS syntax check; no unit, no e2e, no lint, no a11y, no security workflow.
3. **Tests:** `tests/` is **gitignored** (`.gitignore` lines 4–6) and absent from the repo, although `package.json` and `FRONTEND.md` reference unit (`node --test`) and Playwright e2e suites. Local-only in practice.
4. **Docs:** no `docs/` directory in the repo at all. `CHANGELOG.md`, `docs/DECISIONS.md`, `docs/DATABASE.md`, `docs/openapi.yaml`, `.env.example`, `LICENSE`, `NOTICE`, Docker, composer, PHPStan/CS-Fixer are all absent.
5. **License:** `package.json` declares `"license": "MIT"`; **no LICENSE file exists** (glob `**/LICENSE*` → none); README has **no License section** (removed in commit `4465c78`). Declared-but-unbacked and internally inconsistent — needs a decision (see §8).
6. **Fonts:** loaded via `@import url('https://fonts.googleapis.com/...')` in `planify.css` line 9 — **not self-hosted** (brief requires self-host + font-display: swap).
7. **Security headers / CSP:** none (static server only; no nginx conf in repo).
8. **Offline-first / service worker:** no SW in repo.
9. **E-mail, push, jobs, queue, Redis:** none.
10. **FRONTEND.md staleness:** references `public/index.html`, `public/login.html`, `public/register.html`, `public/dashboard.html` and "fully static — no PHP is required"; the repo previously had `.php` entry points and the frontend has now been converted to plain static `.html` files, so no PHP/XAMPP is required to run the frontend. Line 39 exceeds the read tool's 2000-char display limit and should be re-read in chunks before relying on its content. *(Correction 2026-11-19: the manifest.json issue flagged in the first audit pass was a display artifact — file re-verified valid via node JSON.parse.)*
11. **README staleness:** project-structure block lists only three JS files under `assets/js` and omits the empty stubs; the "demo credentials" block exists only in the `java/` copy of the prototype, not in the clone.
12. **Two divergent prototype copies** exist on the user's machine (`C:/Users/Hp/Desktop/java` and the cloned `C:/Users/Hp/Desktop/planify`) — merge scripts in `planify-verify/` exist but no canonical copy has been reconciled into the repo.

## 6. Source-of-truth map (for the teams)

- Pure logic: `public/assets/js/planify-core.js` (+ node unit tests, local-only).
- Institution rules: `public/assets/js/universities.js`.
- UI/data wiring: `public/assets/js/planify.js`.
- Design tokens: `public/assets/css/planify.css`.
- App shell: `public/index.html`.
- Docs: `README.md`, `FRONTEND.md`.

## 7. Feature surface at audit time (from code)

Pages: Dashboard, Insights, My Tasks, My Calendar, Book an Appointment, My Availability, Profile & Settings. Overlays: task modal, slot modal, shortcuts, focus session, command palette, zen. Intro/landing. Kanban (3 columns, DnD + keyboard), list view, dashboard "Up next" rank, agenda 5-day strip, notifications, focus timer/zen, sounds+quiet hours, reminders seam, appearance/theming, auth (prototype), booking flow, availability editor, ICS import/export.

## 8. Open decisions for the human (blocking on answers)

1. **License.** `package.json` says MIT; no LICENSE file; README license section removed. Decide (proprietary/commercial expected) and add `LICENSE` + `NOTICE` (third-party code/fonts: Google Fonts / Fraunces / Archivo are OFL/Bundled? — verify before writing NOTICE).
2. Backend approach: greenfield PHP MVC-lite vs. evolving the empty scaffolds.
3. Repo canonical location & whether the `java/` copy should be reconciled.

---

*Next: `docs/PHASE-PLAN.md` — phased production plan + gates.*
