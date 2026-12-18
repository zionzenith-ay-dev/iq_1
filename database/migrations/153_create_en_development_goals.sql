-- IQSkool — Create table en_development_goals
--
-- File:    database/migrations/153_create_en_development_goals.sql
-- Phase:   3 · Step 3.4 EdNet v2: appraisal and Ed-Connect (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for en_development_goals).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS en_development_goals (
  id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NULL,
  educator_id CHAR(36) NOT NULL,
  appraisal_id CHAR(36) NULL,
  title VARCHAR(200) NOT NULL,
  success_measure VARCHAR(255) NULL,
  linked_course_ids JSON NOT NULL DEFAULT ('[]'),
  due_on DATE NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'open' CHECK (status IN ('open','in_progress','achieved','dropped')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_goal_educator (educator_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
