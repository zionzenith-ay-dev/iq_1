-- IQSkool — Create table ol_sponsors
--
-- File:    database/migrations/143_create_ol_sponsors.sql
-- Phase:   3 · Step 3.1 Olympiad (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- Sponsors of a season or contest, shown by name on public event pages (adults' pages may link to them; learners'
-- pages never show sponsor links — SG-09). Shown only once approved.

CREATE TABLE IF NOT EXISTS ol_sponsors (
id CHAR(36) NOT NULL PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  website VARCHAR(255) NULL,
  tier VARCHAR(8) NOT NULL DEFAULT 'partner' CHECK (tier IN ('title','gold','partner')),
  season_id CHAR(36) NULL,
  contest_id CHAR(36) NULL,
  approved_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_sponsor_contest (contest_id),
  KEY ix_sponsor_season (season_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
