-- IQSkool — Create table en_tutors
--
-- File:    database/migrations/160_create_en_tutors.sql
-- Phase:   4 · Step 4.x Ecosystem (year 2) (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for en_tutors).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS en_tutors (
  user_id CHAR(36) PRIMARY KEY,
  headline VARCHAR(160) NOT NULL DEFAULT '',
  bio TEXT NULL,
  exams JSON NOT NULL DEFAULT ('[]'),
  subjects JSON NOT NULL DEFAULT ('[]'),
  monthly_rate_minor BIGINT NOT NULL DEFAULT 0 CHECK (monthly_rate_minor >= 0),
  sessions_per_week TINYINT NOT NULL DEFAULT 2,
  max_students SMALLINT NOT NULL DEFAULT 10,
  status VARCHAR(10) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','active','paused','suspended')),
  tier VARCHAR(10) NULL CHECK (tier IN ('platinum','gold','silver')),
  score DECIMAL(4,2) NULL,
  percentile DECIMAL(5,2) NULL,
  eligibility_checked_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_tutor_status (status, tier)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
