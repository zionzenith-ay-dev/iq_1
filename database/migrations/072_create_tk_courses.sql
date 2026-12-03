-- IQSkool — Create table tk_courses
--
-- File:    database/migrations/072_create_tk_courses.sql
-- Phase:   1 · Step 1.3 TechKids (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for tk_courses).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS tk_courses (
  id CHAR(36) PRIMARY KEY,
  slug VARCHAR(80) NOT NULL,
  title VARCHAR(160) NOT NULL,
  summary VARCHAR(400) NOT NULL DEFAULT '',
  category VARCHAR(30) NOT NULL DEFAULT 'coding',
  tier VARCHAR(8) NOT NULL CHECK (tier IN ('free','pro','elite','genius')),
  min_age TINYINT NOT NULL,
  max_age TINYINT NOT NULL DEFAULT 18,
  duration_weeks TINYINT NULL,
  runtime VARCHAR(160) NOT NULL DEFAULT '',
  status VARCHAR(10) NOT NULL DEFAULT 'published' CHECK (status IN ('draft','published','retired')),
  sort_order SMALLINT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_course_slug (slug),
  KEY ix_course_tier (status, tier),
  FULLTEXT KEY ft_course (title, summary)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
