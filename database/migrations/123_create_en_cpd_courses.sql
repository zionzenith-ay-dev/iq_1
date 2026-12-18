-- IQSkool — Create table en_cpd_courses
--
-- File:    database/migrations/123_create_en_cpd_courses.sql
-- Phase:   2 · Step 2.4 EdNet v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for en_cpd_courses).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS en_cpd_courses (
  id CHAR(36) PRIMARY KEY,
  slug VARCHAR(80) NOT NULL,
  title JSON NOT NULL,
  category VARCHAR(30) NOT NULL,
  audience VARCHAR(20) NOT NULL CHECK (audience IN ('educators','parents','school_leaders','childrens_homes','special_needs','management')),
  format VARCHAR(10) NOT NULL DEFAULT 'self_paced' CHECK (format IN ('self_paced','cohort')),
  cpd_hours DECIMAL(5,2) NOT NULL,
  modules_count TINYINT NOT NULL DEFAULT 0,
  accreditation JSON NULL,
  product_code VARCHAR(60) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','published','coming_soon','retired')),
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_cpd_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
