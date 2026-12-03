-- IQSkool — Special competitions in the IQSkool Olympiad
--
-- File:    database/migrations/218_alter_ol_contests_special.sql
-- Phase:   3 · Step 3.1 Olympiad (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- The Olympiad has two kinds of competition: the annual Olympiad (a season's qualifier rounds and final) and special
-- competitions (one-off events such as an Independence Day challenge or a partner-sponsored contest). Daily, weekly and
-- monthly contests stay as practice rounds. This adds 'special' to the allowed contest kinds.

-- The original column-level CHECK on kind is removed by restating the column without it.
ALTER TABLE ol_contests MODIFY kind VARCHAR(10) NOT NULL;
ALTER TABLE ol_contests DROP CONSTRAINT IF EXISTS chk_contest_kind;
ALTER TABLE ol_contests ADD CONSTRAINT chk_contest_kind CHECK (kind IN ('daily','weekly','monthly','qualifier','final','special'));
