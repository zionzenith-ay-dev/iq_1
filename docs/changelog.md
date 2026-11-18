# IQSkool — Changelog

> Owner: Tech lead · Status: Current
> Purpose: what changed in each release, in plain words. Format: [release-management.md](./release-management.md). Newest first.

## Unreleased

### Added
- Full documentation set: architecture, database (MariaDB), API, client requirements, operations, prompt log, dev timeline and supporting docs.
- `scaffold.py` and the complete placeholder file tree (pages, handlers, API, migrations, tests, content folders).
- Landing page: bulk plans row (Family, Family Plus, Teacher Pro, School).

### Changed
- Product renamed from IQBoom to **IQSkool**.
- Landing page prices: Elite ₦6,500, Genius ₦9,000; FAQ ages 5–18; EdNet card.

### Known issues
- Pages return "not built yet" (HTTP 501) until each step in `docs/a0_dev.md` is built.
