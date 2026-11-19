# IQSkool — Accessibility

> Owner: Product designer + QA · Last reviewed: 2026-11-19 · Status: Current
> Purpose: targets, how we test, and known gaps. Related: [brand-and-design-system.md](./brand-and-design-system.md) · [qa-guide.md](./qa-guide.md)

## 1. Target

**WCAG 2.2 AA** for every page, plus child-specific needs: read-aloud for ages 5–7, dyslexia-friendly font option, low-literacy parent support (icons, voice notes on WhatsApp reports).

## 2. Requirements

| Area | Rule |
|---|---|
| Structure | One `h1` per page, logical headings, landmarks (`header`, `nav`, `main`, `footer`) |
| Forms | Visible labels, help text, errors in text linked with `aria-describedby`, no placeholder-only labels |
| Colour | Contrast 4.5:1 (text), 3:1 (large text, UI); never colour alone for correct/wrong |
| Keyboard | Every action reachable; visible focus ring; no keyboard traps; skip link |
| Touch | Targets ≥ 44 px (≥ 48 px for ages 5–7) |
| Media | Captions on all video; transcripts; no autoplay; audio controls |
| Motion | Respect `prefers-reduced-motion`; no flashing over 3 times per second |
| Timing | CBT accommodations: extra time setting per learner (teacher/guardian); warnings before time-outs |
| Games | Keyboard play for chess and quests; colour-blind-safe pieces and tiles; screen-reader move announcements |
| Language | `lang` attribute per page and per foreign-language snippet (Q-Lang) |
| Maths | KaTeX with MathML output for screen readers |
| PIN / picture password | Large targets, audio labels, no time pressure |

## 3. How we test

Automated **axe-core** checks (`npm run a11y`, `scripts/a11y-check.js`, in CI): WCAG 2.2 A/AA rules on public, learner, parent, teacher, tutor and staff pages — including the `/admin/ui` gallery with all four age-band themes — at desktop and phone widths and in dark mode (105 page views, no violations on 19 Nov 2026); Lighthouse accessibility ≥ 95; manual keyboard pass and screen-reader pass (TalkBack on Android, NVDA on Windows, VoiceOver on iOS) on key journeys each release; yearly external audit.

## 4. Known gaps

| Gap | Plan |
|---|---|
| Heritage-language TTS quality | Native-speaker audio recordings (Q-Lang) |
| Drag-and-drop Kanban | Keyboard alternative (move buttons) required in step 1.3 |

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-19-nov-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| AX-01 | axe-core WCAG 2.2 A/AA check in CI across roles, phone width and dark mode | ✅ | 0.5 | `scripts/a11y-check.js` · `package.json` · `.github/workflows/ci.yml` |
| AX-02 | Read-aloud on lessons and practice for ages 5–11 | ✅ | 0.5 | `public/assets/js/dashboard.js` · `templates/partials/band-theme.php` |
| AX-03 | Skip link, landmarks and one `h1` per page | ✅ | 0.5 | `templates/header.php` · `templates/dashboard-layout.php` |
| AX-04 | Labels, hints and errors linked to fields | ✅ | 0.5 | `templates/partials/field.php` |
| AX-05 | Reduced motion and visible focus | ✅ | 0.5 | `public/assets/css/base.css` · `public/assets/css/dashboard.css` |
| AX-06 | Large targets for ages 5–7 | ✅ | 0.5 | `public/assets/css/bands.css` |
| AX-07 | Lighthouse accessibility ≥ 95 in CI; manual screen-reader pass each release | ☐ | L.1 | `.github/workflows/ci.yml` |
| AX-08 | Dyslexia-friendly font option | ☐ | 0.8 | `public/account/profile.php` |
| AX-09 | Maths with MathML output | ☐ | 1.2 | `public/assets/js/lesson-player.js` |
| AX-10 | Captions and transcripts on every video | ☐ | 1.1 | `includes/content_functions.php` |
| AX-11 | Keyboard alternative for Kanban | ☐ | 1.3 | `public/assets/js/kanban.js` |
| AX-12 | Extra time per learner in CBT | ☐ | 2.1 | `public/assets/js/cbt.js` |
| AX-13 | Keyboard play and move announcements in games | ☐ | 2.2 | `public/assets/js/chess-board.js` |
