# IQSkool — Progress Tracking: which doc to read

> Owner: Lead Product Developer · Last reviewed: 2026-12-02 · Status: Current
> Purpose: one list of the docs that show **how far the build has got**, what each one answers, and how it stays correct. Start here when you want to know what is done, what is next, or what is left.

## 1. The docs, in the order to read them

| # | Doc | Answers | Kept current by | Checked in CI |
|---|---|---|---|---|
| 1 | [a0_dev.md §2b — Build status, step by step](./a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026) | For every build step (0.1 … 3.6, L.1): **not started / started / partly / mostly done / done**, what is built and what is left. The headline view. | Hand-written; updated with each batch of work | Indirectly (build maps below) |
| 2 | [ideal-file-set.md](./ideal-file-set.md) | Every file the finished SaaS needs, by role and area: **built, shell or placeholder**; the **build stages** (the order to create what is still needed); what is left per build step. | **Generated** by `composer files` (`scripts/ideal-file-set.php`) from the file plan and the files on disk | `php scripts/ideal-file-set.php --check` |
| 3 | [functionality-summary.md](./functionality-summary.md) | Counts of what works today: live pages per role, handlers, tables, seeded content, tests. | **Generated** by `composer summary` from the code and a freshly seeded database | `scripts/functionality-summary.php --check` |
| 4 | [content-tracker.md](./content-tracker.md) | Every learning module (subjects, topics, courses, modules, games, exams) with its title and how complete it is: **complete, partial, described, outline**. | **Generated** by `composer content` from `content/` and the seeds | `scripts/content-tracker.php --check` |
| 4b | [page-features.md](./page-features.md) | Every page: built, working shell or placeholder; what it does, who can open it, its layout, the partials it uses and the handlers it posts to. | **Generated** by `composer pages` (`scripts/docs-pages.php`) from the page files | `scripts/docs-pages.php --check` |
| 5 | Build maps (`## Build map` in the spec docs: auth-guide, billing, security, safeguarding, roles, privacy-engineering, ai-integration, API, content-guide, deployment, product-brief and others) | Per requirement (AU-01, BL-04, SF-17 …): ☐ / ◐ / ✅, the build step and the files that deliver it. | Hand-written next to the spec | `DocsBuildMapTest`: a ✅ row may only name real code, a ◐ row at least one real file |
| 6 | [dev-stages.md](./dev-stages.md) | Every planned file grouped by build step, with its purpose. | **Generated** by `python3 scaffold.py` | `python3 scaffold.py --check` |
| 7 | [file-plan.tsv](./file-plan.tsv) · [file-structure.md](./file-structure.md) | The full file plan as data (path, kind, phase, step, description) and as a tree. Feeds the ideal file set. | **Generated** by `python3 scaffold.py` | `python3 scaffold.py --check` |
| 8 | [data-dictionary.md](./data-dictionary.md) | Every table and column that exists, from the migrated database. | **Generated** by `composer docs:generated` (`scripts/db-docs.php`) | `scripts/db-docs.php --check` |
| 9 | [remaining-work.md](./remaining-work.md) | Work that is **not engineering**: client decisions, content, legal, accounts, partners — with P0/P1/P2 priority. | Hand-written | — |
| 10 | [launch-checklist.md](./launch-checklist.md) | What must be true before go-live. | Hand-written | — |
| 11 | [changelog.md](./changelog.md) | What changed, release by release. | Hand-written with each change | — |
| 12 | [PROMPT_LOG.md](./PROMPT_LOG.md) · [prompt-feedback.md](./prompt-feedback.md) | Every request made to the build team (log: interpretation and verification) and every reply written after it, word for word (feedback), to trace and review any output. | Log hand-written with each request; feedback rebuilt after each prompt from the session transcript | `python3 scripts/prompt-feedback-sync.py <transcript.jsonl>` |
| 13 | [efficiency-and-qa.md](./efficiency-and-qa.md) | Duplicates and overlaps found, and what was merged or reworked. | Hand-written | — |
| 14 | [progress.md](./progress.md) | Each module in brief: core features, content done today and the target for full content. | Hand-written from content-tracker.md | — |
| 14 | CI (`.github/workflows/ci.yml`) and the pull request | Whether the current code passes every check: tests, architecture, lint, generated docs, smoke, sign-in journeys, accessibility. | Runs on every pull request and every push to main | — |

## 2. Which doc for which question

| Question | Read |
|---|---|
| How far along is the whole project? | a0_dev.md §2b |
| Which pages or files are still missing, and in what order should they be built? | ideal-file-set.md §2–§5 |
| What can a learner, parent, tutor, author or admin actually use today? | functionality-summary.md, page-features.md |
| How much content is written? | content-tracker.md |
| Is a specific requirement (security, billing, safeguarding …) done? | The **Build map** in that spec doc |
| What does step 2.3 involve, file by file? | dev-stages.md |
| What is blocking launch that engineers cannot do? | remaining-work.md, launch-checklist.md |
| What changed recently? | changelog.md, PROMPT_LOG.md |

## 3. Regenerating the generated docs

Run after any change to code, the file plan, migrations or content (needs a freshly migrated and seeded database for 3, 4 and 8):

```bash
python3 scaffold.py
```

```bash
composer docs:generated
```

Then check them all in one go (the same checks CI runs):

```bash
composer docs:check
```

CI fails if any generated doc is out of date, so the numbers in docs 2, 3, 4, 4b, 6, 7 and 8 always match the code on the branch.
