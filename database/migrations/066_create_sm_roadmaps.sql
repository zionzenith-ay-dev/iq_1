-- IQSkool — Create table sm_roadmaps
--
-- File:    database/migrations/066_create_sm_roadmaps.sql
-- Phase:   1 · Step 1.2 StudyMate (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- One learning roadmap per learner per subject: an ordered plan of lessons and practice, built from a placement test
-- (diagnostic) or from the subject's topic order. Topic-level for now (content/studymate/*/subject.json); the skill-level
-- goal JSON in DATABASE.md arrives with the skill graph (step 1.1). Only one active roadmap per subject.
-- Table design: docs/DATABASE.md §5.6.

CREATE TABLE IF NOT EXISTS sm_roadmaps (
  id CHAR(36) NOT NULL PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  level_code VARCHAR(20) NOT NULL,
  subject_code VARCHAR(40) NOT NULL,
  source VARCHAR(12) NOT NULL DEFAULT 'subject' CHECK (source IN ('diagnostic','subject','teacher')),
  status VARCHAR(10) NOT NULL DEFAULT 'active' CHECK (status IN ('active','archived')),
  assigned_by CHAR(36) NULL,
  version INT NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_rm_learner (learner_id, status, level_code, subject_code),
  CONSTRAINT fk_rm_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
