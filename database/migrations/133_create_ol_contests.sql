-- IQSkool — Create table ol_contests
--
-- File:    database/migrations/133_create_ol_contests.sql
-- Phase:   3 · Step 3.1 Olympiad (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for ol_contests).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS ol_contests (
  id CHAR(36) PRIMARY KEY,
  season_id CHAR(36) NULL,
  name VARCHAR(160) NOT NULL,
  kind VARCHAR(10) NOT NULL,
  CONSTRAINT chk_contest_kind CHECK (kind IN ('daily','weekly','monthly','qualifier','final')),
  subject VARCHAR(12) NOT NULL CHECK (subject IN ('MATH','SCIENCE','INFORMATICS','LANGUAGE','CHESS','GENERAL')),
  division VARCHAR(12) NOT NULL,
  region_scope VARCHAR(12) NOT NULL DEFAULT 'NG',
  starts_at DATETIME(3) NOT NULL,
  ends_at DATETIME(3) NOT NULL,
  max_score FLOAT NOT NULL DEFAULT 100,
  entry_fee_minor BIGINT NOT NULL DEFAULT 0,
  rules JSON NOT NULL DEFAULT ('{}'),
  status VARCHAR(10) NOT NULL DEFAULT 'scheduled' CHECK (status IN ('scheduled','live','marking','published','cancelled')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_contest_starts (starts_at),
  CONSTRAINT fk_contest_season FOREIGN KEY (season_id) REFERENCES ol_seasons(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
