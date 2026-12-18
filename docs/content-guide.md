# IQSkool — Content Guide

> Owner: Head of Curriculum · Last reviewed: 2026-11-19 · Status: Current
> Purpose: how lessons, questions, projects, games, competitions and teacher resources are written, reviewed and published. Related: [OPERATIONS.md P5](./OPERATIONS.md) · `content/` · `/admin/content/*` Current titles and completeness of every subject, course, topic and module: [content-tracker.md](./content-tracker.md) (generated).

## 1. Structure of each content type

| Type | Structure |
|---|---|
| **Lesson** (StudyMate) | Title · level and class · skill codes · objective (1 sentence) · hook (local context) · explanation (≤ 5 min video or ≤ 400 words) · 2 worked examples · check-for-understanding (3 items) · summary · read-aloud script |
| **Item** (question) | Stem · type (mcq, multi-select, numeric, short text, ordering, matching, code, essay) · options · answer key · ≥ 2 hints (graded) · worked solution · misconception per distractor · skill codes · exam tags · difficulty · source and licence |
| **Lab** | Goal · materials (simulation/manipulative) · steps · questions · expected observations |
| **TechKids course** | Outcomes · modules · exercises with visible and hidden tests · 2–4 projects with Kanban milestones · assessment rubric · badge (template in `content/techkids/<slug>/README.md`) |
| **Mock blueprint** | Exam · sections · item counts by skill · duration · rules (calculator, navigation) |
| **Puzzle / quest level** | Goal · rules · allowed blocks/moves · solution · skills · stars criteria |
| **Competition paper** | Problems with variants, solutions, marking scheme, double-reviewed |
| **EdNet resource** | Kind · framework, class, subject, term, week · objectives · body · licence |
| **CPD course** | Outcomes · units (15–60 min) · quizzes · practicum task · CPD hours · assessment |

## 2. Style rules

- Plain language at the target reading level; short sentences; one idea per paragraph.
- Local names (Tobi, Amaka, Musa, Efua), places (Lagos, Kano, Accra, Nairobi) and ₦ prices; balance of genders, regions and religions.
- Maths in KaTeX; units always written; diagrams with alt text.
- No brand names, no violence, no stereotypes, no political or religious persuasion.
- Every video has captions; every image has alt text.

## 3. Difficulty levels

1 Foundation · 2 Developing · 3 Secure · 4 Extended · 5 Olympiad. Calibrated later from data (IRT) — authors' estimate first.

## 4. Levels and curricula

StudyMate: **Elementary** (Nursery 3 – Primary 6), **Middle School** (JSS 1–3), **High School** (SSS 1–3), **A-Level**. NG-NERDC mapping first; UK, Ghana, Kenya and US mappings added as packs. Every item and lesson carries skill codes from the unified skill graph (`content/curriculum/skill-graph/`).

## 5. Licensing and sources

| Source | Rule |
|---|---|
| Original (IQSkool) | Default; written to the syllabus |
| Past exam questions | Only with a licence from the exam body or publisher, recorded per item |
| Open content | Only with a compatible licence (e.g. CC BY), attributed |
| AI-drafted | Self-hosted models only; always reviewed by two humans; flagged as AI-assisted |
| Word lists (word game) | Open lists or licensed lists; offensive words filtered |

Unlicensed content can't be published (enforced by `cnt_items.licence`).

## 6. Review workflow

```text
draft → peer review → subject-expert review → localisation (if needed) → content QA → published → (retired)
```

Published versions are immutable; edits create a new version. Wrong answers reported by users are fixed within 24 hours.

## 7. Quality checklist (every piece)

- [ ] Aligned to skill codes and level
- [ ] Correct answer verified by a second person (maths checked by solver where possible)
- [ ] Hints don't give the answer away
- [ ] Reading level appropriate for the band
- [ ] Culturally relevant and free of bias
- [ ] Accessible (alt text, captions, read-aloud script)
- [ ] Source and licence recorded
- [ ] Renders correctly on a 360 px phone and offline pack

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| CN-01 | StudyMate lessons and practice as reviewed JSON, validated by tests | ✅ | 1.1 | `content/studymate/` · `includes/studymate_functions.php` · `tests/Unit/StudymateFunctionsTest.php` |
| CN-02 | TechKids courses and modules, validated by tests | ✅ | 1.1 | `content/techkids/` · `includes/techkids_functions.php` · `tests/Unit/TechkidsFunctionsTest.php` |
| CN-03 | EdNet courses with lessons and quizzes | ✅ | 2.4 | `content/ednet/cpd/` · `includes/ednet_cpd_functions.php` · `tests/Feature/CoursesAndCredentialsTest.php` |
| CN-04 | Every outline topic and module has a description, time and price | ✅ | 1.1 | `content/studymate/` · `content/techkids/` · `scripts/functionality-summary.php` |
| CN-05 | Content counts by status, regenerated and checked in CI | ✅ | 1.1 | `scripts/functionality-summary.php` · `docs/functionality-summary.md` |
| CN-14 | Every module's titles with their completeness, regenerated and checked in CI | ✅ | 1.1 | `scripts/content-tracker.php` · `docs/content-tracker.md` |
| CN-06 | Review workflow — draft → review → publish with a two-person rule in the authoring studio, plus tutor-subject review | ✅ | 1.1 | `public/author/review.php` · `includes/content_functions.php` · `includes/marketplace_functions.php` |
| CN-07 | Skill codes from the skill graph on every lesson and item | ☐ | 1.1 | `content/curriculum/` |
| CN-08 | Licence recorded per item; unlicensed items can't publish; versions immutable — built: versions kept per save; left: licence field and publish check | ◐ | 1.1 | `includes/content_functions.php` |
| CN-09 | Report a wrong answer; fixed within 24 hours | ☐ | 0.10 | `public/handlers/safety-report.php` |
| CN-10 | Labs and end-of-topic quizzes | ☐ | 1.2 | `public/assets/js/practice.js` |
| CN-11 | Code labs (Blockly, Pyodide) and projects | ☐ | 1.3 | `public/assets/js/pyodide-runner.js` · `public/assets/js/blockly-loader.js` |
| CN-12 | Offline content packs | ✅ | 1.6 | `scripts/build-content-packs.php` · `includes/sync_functions.php` |
| CN-13 | Mock blueprints and item bank | ✅ | 2.1 | `includes/examprep_functions.php` · `public/exam-manager/blueprints.php` · `public/exam-manager/item-bank.php` |
