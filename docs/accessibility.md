# IQSkool — Accessibility

> Owner: Product designer + QA · Last reviewed: 2026-11-18 · Status: Current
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
| Legacy landing page (`index_ok2.php`) has inline styles and unlabeled icons | Rebuilt in step 0.6 |
| Heritage-language TTS quality | Native-speaker audio recordings (Q-Lang) |
| Drag-and-drop Kanban | Keyboard alternative (move buttons) required in step 1.3 |
