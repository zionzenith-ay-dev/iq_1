# IQSkool — Brand and Design System

> Owner: Product designer · Last reviewed: 2026-11-19 · Status: Current (colours provisional until the new identity, D-12)
> Purpose: one visual language for every page and age band. Related: [accessibility.md](./accessibility.md) · `public/assets/css/` · `templates/partials/` · `/admin/ui`

## 1. Personality and tone

| Trait | Means | Avoid |
|---|---|---|
| Encouraging | Praise effort and progress | Shaming, "wrong!", red-only feedback |
| Clear | Short sentences, one idea per line | Jargon, long paragraphs |
| Warm and African | Local names, places, ₦, everyday contexts | Stereotypes, foreign-only examples |
| Trustworthy (for adults) | Plain facts, real numbers | Hype, unverified claims |

**Reading level:** age 7 for Little Explorers, age 9 for other learner screens, plain adult English for parents and teachers.

## 2. Colour tokens (CSS custom properties in `tokens.css`)

| Token | Light | Dark | Use |
|---|---|---|---|
| `--c-primary` | `#DB2E9A` | `#F06BBF` | Brand, primary buttons |
| `--c-primary-ink` | `#FFFFFF` | `#1A0B14` | Text on primary |
| `--c-accent` | `#F59E0B` | `#FBBF24` | Highlights, streaks |
| `--c-info` | `#1E3A8A` | `#93C5FD` | Links, info |
| `--c-success` | `#16A34A` | `#4ADE80` | Correct, completed |
| `--c-warning` | `#D97706` | `#FBBF24` | Attention |
| `--c-danger` | `#DC2626` | `#F87171` | Errors, destructive |
| `--c-bg` / `--c-surface` | `#FFFFFF` / `#F8FAFC` | `#0F1115` / `#171A21` | Page / cards |
| `--c-text` / `--c-muted` | `#111827` / `#4B5563` | `#F3F4F6` / `#9CA3AF` | Text |
| Module colours | StudyMate `#2563EB`, TechKids `#7C3AED`, ExamPrep `#0891B2`, Olympiad `#C8901A`, MindGames `#16A34A`, EdNet `#0D9488` | lighter variants | Module badges and cards |

All text/background pairs meet WCAG AA (4.5:1; 3:1 for large text). High-contrast theme raises all pairs to 7:1.

## 3. Typography

Headings **Plus Jakarta Sans** (already on the site) or Nunito; body **Inter**; dyslexia-friendly option **Atkinson Hyperlegible**. Scale (rem): 0.875 · 1 · 1.125 · 1.25 · 1.5 · 2 · 2.5. Learner bands 1–2 use one step larger.

## 4. Spacing, radius, elevation, motion

Spacing 4-px grid (4, 8, 12, 16, 24, 32, 48). Radius 8 (inputs), 16 (cards), 999 (pills). Two shadows (card, modal). Motion 150–250 ms ease-out; respects `prefers-reduced-motion`.

## 5. Age-band themes (`bands.css`, `body.band-<name>`)

Built 19 Nov 2026: learner pages get `band-little`, `band-junior`, `band-teen` or `band-senior` from the learner's age band; the same classes on any wrapper preview a band (the `/admin/ui` gallery shows all four). Little Explorers and Junior Builders also get a **Read aloud** button on lessons and practice (the browser's own speech engine; nothing leaves the device). A mascot waits for the new identity (D-12).


| Band | Visual rules |
|---|---|
| Little Explorers (5–7) | Larger type and tap targets (≥ 48 px), icons with every label, mascot, read-aloud button on every text, no small print |
| Junior Builders (8–11) | Bright cards, stars and badges, guided steps |
| Teen Innovators (12–14) | Calmer palette, streaks and leagues, more density |
| Senior Achievers (15–18) | Adult-like, data-rich dashboards, exam focus |

## 6. Components (PHP partials + CSS)

| Component | States |
|---|---|
| Button (primary, secondary, ghost, danger) | default, hover, focus, active, disabled, loading |
| Input, select, textarea, checkbox, radio, PIN pad, picture-password grid | default, focus, error, disabled, help text |
| Card, module card, course card, level card, price card | default, hover, selected, locked (plan) |
| Table | sortable, empty, loading, responsive stacked on mobile |
| Tabs, stepper, breadcrumbs, pagination | active, disabled |
| Badge, progress ring, streak flame | levels by value |
| Alert, toast, modal | info, success, warning, error |
| Empty state | illustration + one action |

The staff gallery `/admin/ui` shows every component in every band and theme.

## 7. Iconography and illustration

One outline icon set (Font Awesome until a custom set exists). Illustrations show African children and teachers of different skin tones, abilities and settings (city and rural), no stereotypes. No photos of real children without written consent.

## 8. Accessibility rules

Visible focus ring (2 px, `--c-info`), labels on every input, errors described in text (not colour only), 44–48 px tap targets, captions on video, keyboard-complete games, no autoplay. Details: [accessibility.md](./accessibility.md).

## 9. Voice examples

| Situation | Learner (band 2) | Parent |
|---|---|---|
| Wrong answer | "Nearly! Let's look at step 2 together." | — |
| Streak lost | "New week, new streak. You've got this!" | "Tobi missed 2 days. A 10-minute session tonight restarts the streak." |
| Payment failed | — | "Your payment didn't go through. Try bank transfer or USSD — your child's progress is safe." |

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-19-nov-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| DS-01 | Colour, type, spacing and motion tokens with dark and higher-contrast modes | ✅ | 0.5 | `public/assets/css/tokens.css` · `public/assets/css/base.css` |
| DS-02 | Components: buttons, chips, badges, alerts, callouts, fields, cards, tiles, tables, tabs | ✅ | 0.5 | `public/assets/css/components.css` · `templates/partials/field.php` · `templates/partials/empty-state.php` |
| DS-03 | Public and dashboard layouts | ✅ | 0.5 | `templates/header.php` · `templates/footer.php` · `templates/dashboard-layout.php` · `public/assets/css/dashboard.css` |
| DS-04 | Four age-band themes | ✅ | 0.5 | `public/assets/css/bands.css` · `config/bands.php` · `templates/partials/band-theme.php` |
| DS-05 | SVG charts and progress (no chart library, CSP-safe) | ✅ | 0.5 | `includes/view_functions.php` |
| DS-06 | PIN pad and picture-password grid | ✅ | 0.7 | `templates/partials/child-secret.php` |
| DS-07 | Gallery of every component and band | ✅ | 0.5 | `public/admin/ui.php` |
| DS-08 | Print styles for reports and certificates | ✅ | 0.5 | `public/assets/css/print.css` |
| DS-09 | Toast, modal, stepper, pagination and table partials | ☐ | 1.4 | `templates/partials/toast.php` · `templates/partials/modal.php` · `templates/partials/pagination.php` |
| DS-10 | Dyslexia-friendly font setting | ☐ | 0.8 | `public/account/profile.php` |
| DS-11 | Mascot and new identity (D-12) | ☐ | L.3 | `public/assets/css/tokens.css` |
