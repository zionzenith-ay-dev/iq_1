-- IQSkool — Create table cur_levels
--
-- File:    database/migrations/051_create_cur_levels.sql
-- Phase:   1 · Step 1.1 Curriculum, content and authoring studio (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for cur_levels).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS cur_levels (
  code VARCHAR(20) PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  classes VARCHAR(80) NOT NULL,
  ages VARCHAR(20) NOT NULL,
  min_age TINYINT NOT NULL,
  max_age TINYINT NOT NULL,
  summary VARCHAR(255) NOT NULL DEFAULT '',
  sort_order TINYINT NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
