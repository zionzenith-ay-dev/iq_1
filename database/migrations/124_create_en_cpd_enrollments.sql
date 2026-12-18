-- IQSkool — Create table en_cpd_enrollments
--
-- File:    database/migrations/124_create_en_cpd_enrollments.sql
-- Phase:   2 · Step 2.4 EdNet v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for en_cpd_enrollments).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS en_cpd_enrollments (
  educator_id CHAR(36) NOT NULL,
  course_id CHAR(36) NOT NULL,
  org_id CHAR(36) NULL,
  cohort_id CHAR(36) NULL,
  progress_pct FLOAT NOT NULL DEFAULT 0,
  completed_modules JSON NOT NULL DEFAULT ('{}'),
  status VARCHAR(10) NOT NULL DEFAULT 'active' CHECK (status IN ('active','completed','withdrawn')),
  completed_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (educator_id, course_id),
  KEY ix_ce_org (org_id),
  CONSTRAINT fk_ce_course FOREIGN KEY (course_id) REFERENCES en_cpd_courses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
