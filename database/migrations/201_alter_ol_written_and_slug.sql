-- IQSkool — Olympiad written answers, public event slugs, and scheduled mocks on sittings
--
-- File:    database/migrations/201_alter_ol_written_and_slug.sql
-- Phase:   3 · Step 3.1 Olympiad (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- Contests can include written problems that judges mark (answers up to 4,000 characters). Every contest gets a slug
-- for its public page (/olympiad/event?slug=). Mock sittings remember the scheduled mock they belong to.

ALTER TABLE ol_contest_problems
  MODIFY kind VARCHAR(8) NOT NULL;
ALTER TABLE ol_contest_problems DROP CONSTRAINT chk_ol_contest_problems_kind;
ALTER TABLE ol_contest_problems ADD CONSTRAINT chk_ol_contest_problems_kind CHECK (kind IN ('mcq','numeric','written'));

ALTER TABLE ol_submissions
  MODIFY answer TEXT NOT NULL;

ALTER TABLE ol_contests
  ADD COLUMN slug VARCHAR(100) NULL AFTER name,
  ADD UNIQUE KEY uq_contest_slug (slug);

UPDATE ol_contests SET slug = CONCAT(LOWER(TRIM(BOTH '-' FROM REGEXP_REPLACE(name, '[^A-Za-z0-9]+', '-'))), '-', LEFT(REPLACE(id, '-', ''), 6)) WHERE slug IS NULL;
