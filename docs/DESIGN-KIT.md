# PLANIFY — Design Kit (v1, Phase 0)

- **Owner:** [DESIGN] · **Status:** delivered from verified code · **Date:** 2026-11-19
- **Sources of truth (code wins over the production brief on conflicts):**
  - `public/assets/css/planify.css` (1,660 lines, tokens + components)
  - `public/assets/js/planify.js`, `public/assets/js/planify-core.js`, `public/assets/js/universities.js`
  - `public/index.html`, `public/login.html`, `public/register.html`
  - `FRONTEND.md`, `README.md`
- Conflicts between the production brief (§4) and the shipped tokens are recorded in `docs/DECISIONS.md`.

## 1. Colour

### 1.1 Surfaces (light / dark)

| Token | Light | Dark |
|---|---|---|
| `--paper` | `#F4F0E7` | `#171510` |
| `--card` | `#FFFDF7` | `#232019` |
| `--ink` | `#1C1A15` | `#F3EEE2` |
| `--muted` | `#6B6759` | `#A39D8D` |
| `--rule` | `#E0D9C9` | `#37332B` |

Derived via `color-mix()` (`--paper-2`, `--rule-2`, `--ghost`, `--today-bg`, …).

### 1.2 Accents (action)

Paper-tuned bases (`[data-accent=…]`): green `#1F6F50`, blue `#2B5F9E`, violet `#6C5CE7`, rose `#B8455F`, amber `#96680F`.
Night-tuned bases (`[data-theme="dark"][data-accent=…]`): green `#1F6F50`, blue `#3D7FD4`, violet `#8C6BF5`, rose `#E05A78`, amber `#C98A1E`.

Semantic: purple `#6C5CE7`, orange `#D97941`, red `#C24B4B` (+`-t`/`-2` tints via color-mix).

### 1.3 Glass (liquid-glass exception)

`--glass-line/sheen/base/hi/edge/drop/drop-lg/hover-glass`, light + dark variants; backdrop blur `blur(14–16px) saturate(1.6–1.7)`.

## 2. Type

- Display: **Fraunces** (`opsz 9..144`, `wght 600..700`); UI: **Archivo** (`400..700`); tabular numerals for figures.
- Scale in use: eyebrow `.64rem`, body `.85/.92rem`, h1 clamp(1.85–2.6rem), h2 1.3rem, panel h2 1.3rem.

## 3. Radius / spacing / motion / icons

- Radius: `--r: 6px` (cards/panels), pill `999px` for glass buttons/chips/segmented/slots.
- Motion: page/modal `.2–.28s`, toast `.22s`, FLIP 240–300ms, zen 400ms; reduced-motion override present.
- Icons: inline SVG sprite `<symbol id="i-*">`, 18px grid, 1.75px stroke, `currentColor` (code) — brief asked 20px; code wins.

## 4. Components delivered in prototype (with states)

Buttons (primary/secondary/text/icon/round + disabled + focus-visible), segmented control, switch-row, chip-row, input/select/textarea (invalid via `:user-invalid`), date/time inputs, task-check, priority-pill, progress bar, kanban column/card (+ DnD, keyboard-operable via arrow keys, drop-target), task table, calendar (month + week + agenda + `.sr-only` full dates), booking (provider card, date-strip, slot, confirm-disabled-until-slot), availability (switch + time inputs), settings tabs (profile/appearance/sounds/notifications/booking-prefs/security), sound studio (10 cues, target switcher, quiet hours, volume), notification panel (unread dot, mark-all-read, enable), toast (undoable), modal, command palette, shortcuts sheet, focus timer/zen, auth cards, intro/landing.

## 5. Accessibility & motion

- `:focus-visible` 2px green; `.sr-only`; kanban keyboard parity; ARIA roles on palette/zen/timer/notifications; `prefers-reduced-motion` override; print stylesheet; PWA; responsive breakpoints **1100 / 820 / 580** px (code) covering the brief's 1440 / 820 / 390 verification set.

## 6. Brief-vs-code deltas (recorded in `docs/DECISIONS.md`)

- Content max width, spacing scale, radius, icon grid, type scale — code tokens are authoritative.

## 7. Open design questions

- Landing copy/voice finalization, illustration set, logo SVG pack (brief §3 deliverables not yet in repo).
