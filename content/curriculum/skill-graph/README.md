# Unified skill graph

> Owner: Curriculum / content team · Last reviewed: 2026-11-18 · Status: Outline (approved structure; lessons and items are produced through [OPERATIONS.md P5](/docs/OPERATIONS.md) and [content-guide.md](/docs/content-guide.md))

## Model

- **Skill code:** `SUBJECT.STRAND.TOPIC.SKILL` (e.g. `MATH.ALG.LINEAR_EQ.ONE_VAR`).
- **Prerequisites:** directed edges between skills (no cycles; checked on import).
- **Framework map:** each skill maps to NG-NERDC (first), UK National Curriculum, Ghana NaCCA, Kenya CBC and US Common Core objectives with class and term.
- **Levels:** Elementary, Middle School, High School, A-Level.

## Files

`skills.csv` (code, subject, title, band, difficulty) · `prerequisites.csv` · `framework_map.csv` — imported by `/admin/content/skills` into `cur_*` tables.

## Process

Subject experts draft per level; second expert reviews; import validates codes, cycles and coverage; changes are versioned.
