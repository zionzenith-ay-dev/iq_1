-- IQSkool — Create table tk_enrollments
--
-- File:    database/migrations/074_create_tk_enrollments.sql
-- Phase:   1 · Step 1.3 TechKids (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- A learner's place in a TechKids course: modules passed (JSON {"index": {"score", "at"}}), progress and completion.
-- Access comes from the learner's plan tier (tk_courses.tier); the first module is a free taster for everyone.
--
-- Table design: docs/DATABASE.md (search for tk_enrollments).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS tk_enrollments (
  org_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  course_id CHAR(36) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'active' CHECK (status IN ('active','completed','paused','dropped')),
  progress_pct FLOAT NOT NULL DEFAULT 0,
  completed_modules JSON NOT NULL DEFAULT ('{}'),
  started_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  completed_at DATETIME(3) NULL,
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (learner_id, course_id),
  KEY ix_te_recent (learner_id, updated_at),
  CONSTRAINT fk_te_course FOREIGN KEY (course_id) REFERENCES tk_courses(id),
  CONSTRAINT fk_te_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
