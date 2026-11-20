# PLANIFY — Decisions Log (ADRs)

- **Status:** living log · **Date:** 2026-11-19

## ADR-0001 — Design tokens are authoritative over the production brief

- **Context:** Brief §4 specifies spacing 4-pt grid, radii, icon grid, type scale; shipped `planify.css` uses px tokens, `--r: 6px`, 18px icon grid, clamp-based scale.
- **Decision:** The code in `public/assets/css/planify.css` wins; brief conflicts recorded here.
- **Consequence:** Design kit (`docs/DESIGN-KIT.md`) is extracted from code, not brief.

## ADR-0002 — License not yet chosen

- **Context:** `package.json` declares MIT; no LICENSE file; README license section removed.
- **Decision:** Pending human decision (proprietary/commercial expected). `LICENSE` + `NOTICE` to be added after.

## ADR-0003 — Backend is greenfield; prototype logic is client-side only

- **Context:** `config/`, `controllers/`, `includes/`, `models/` are empty; all state in localStorage/JS arrays.
- **Decision:** Phase 1 builds the PHP backend from scratch; pure logic from `planify-core.js` ports to PHP with parity tests.

## ADR-0004 — `manifest.json` is valid

- **Context:** First audit pass flagged invalid JSON; re-verification via `node JSON.parse` showed valid (display artifact).
- **Decision:** Record correction; CI JSON-validity job added as regression guard.

## ADR-0005 — Two prototype copies exist

- **Context:** `C:/Users/Hp/Desktop/java` (source-of-record for design gallery work) vs cloned `C:/Users/Hp/Desktop/planify`.
- **Decision:** Canonical repo = cloned `planify` tree; reconciliation with `java/` pending.
