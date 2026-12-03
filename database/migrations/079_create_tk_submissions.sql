-- IQSkool — Create table tk_submissions
--
-- File:    database/migrations/079_create_tk_submissions.sql
-- Phase:   1 · Step 1.3 TechKids (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- A learner's submitted solution to an exercise or a project for review: the code (or a link to their lab run), the
-- automatic check result and the review status.

CREATE TABLE IF NOT EXISTS tk_submissions (
id CHAR(36) NOT NULL PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  exercise_id CHAR(36) NULL,
  project_id CHAR(36) NULL,
  lab_run_id CHAR(36) NULL,
  code MEDIUMTEXT NULL,
  auto_passed TINYINT(1) NULL,
  auto_report JSON NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'submitted' CHECK (status IN ('submitted','reviewed','returned')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_tsub_learner (learner_id, created_at),
  KEY ix_tsub_status (status, created_at),
  CHECK (exercise_id IS NOT NULL OR project_id IS NOT NULL OR lab_run_id IS NOT NULL),
  CONSTRAINT fk_tsub_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
