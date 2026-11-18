# IQSkool — Changelog

> Owner: Tech lead · Status: Current
> Purpose: what changed in each release, in plain words. Format: [release-management.md](./release-management.md). Newest first.

## Unreleased

### Added
- **Public website** built: home, every module page, the Resource Hub catalogue, StudyMate levels, TechKids course library (23 courses), exam pages, pricing from the price book, audience pages, help centre, legal drafts, search, status, contact and school-demo forms.
- **Database foundation:** 62 MariaDB tables, migrate and seed scripts, reference data (price book, levels and subjects, courses, exams, Resource Hub categories).
- **Local development:** Docker stack, Makefile, dev router for PHP's built-in server, smoke test.
- **Resource Hub** module (eBooks, software, ed-tools; own and affiliate) and TechKids courses: Data Analysis, Computer Networking, Project Management, Business Development, Business Intelligence, IoT and Robotics.
- Full documentation set: architecture, database (MariaDB), API, client requirements, operations, prompt log, dev timeline and supporting docs.
- `scaffold.py` and the complete placeholder file tree (pages, handlers, API, migrations, tests, content folders).
- Landing page: bulk plans row (Family, Family Plus, Teacher Pro, School).

### Changed
- Product renamed from IQBoom to **IQSkool**.
- Landing page prices: Elite ₦6,500, Genius ₦9,000; FAQ ages 5–18; EdNet card.

### Known issues
- Signed-in pages return "not built yet" (HTTP 501) until each step in `docs/a0_dev.md` is built; public pages are live.
