# One-off generators (reference only)

These Python scripts produced first versions of hand-maintained files. They were kept outside the repository at first;
they live here now so the history of how files were made is reviewable (see [docs/efficiency-and-qa.md](../../../docs/efficiency-and-qa.md) item E-03).

| Script | Produced | Source of truth now |
|---|---|---|
| `gen_migrations.py` | Real DDL for migrations 001–049 (phase 0), 050–052, 072, 101, 163–170 | The migration files (never edit applied ones) |
| `gen_seeds.py` | Reference seeds (regions, policies, feature switches, price book, levels, courses, exams, categories) | The seed files |
| `content_gen.py`, `content_tk.py` | `content/**/README.md` outlines for StudyMate, ExamPrep and TechKids | The content files |
| `gen_pages.py` | First public pages | The page files |
| `build_dashboards_json.py` | `config/dashboards.json` | `config/dashboards.json` |
| `home_illustrations.py` | The home page illustrations (`public/assets/img/home/*.svg`) | Safe to re-run: it only rewrites those SVG files |

**Do not re-run them** on a working tree: they overwrite files that have since been edited by hand. Run from the repository
root only if you mean to regenerate, then review `git diff` before committing.
