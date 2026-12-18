-- IQSkool — Create table ep_exams
--
-- File:    database/migrations/101_create_ep_exams.sql
-- Phase:   2 · Step 2.1 ExamPrep (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for ep_exams).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS ep_exams (
  code VARCHAR(30) PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  full_name VARCHAR(200) NOT NULL,
  level_code VARCHAR(20) NOT NULL,
  candidates VARCHAR(120) NOT NULL DEFAULT '',
  format VARCHAR(160) NOT NULL DEFAULT '',
  is_cbt BOOLEAN NOT NULL DEFAULT FALSE,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  FULLTEXT KEY ft_exam (name, full_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
