-- IQSkool — Create table tk_projects
--
-- File:    database/migrations/077_create_tk_projects.sql
-- Phase:   1 · Step 1.3 TechKids (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- A learner's own project, usually from a TechKids course (course_slug), planned on a board of tasks.
-- visibility: private (learner and their adults), class (also their teachers); public portfolios need the
-- portfolio_public consent scope and arrive with step 3.x.
-- Table design: docs/DATABASE.md §5.7.

CREATE TABLE IF NOT EXISTS tk_projects (
  id CHAR(36) NOT NULL PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  course_slug VARCHAR(60) NULL,
  title VARCHAR(120) NOT NULL,
  goal VARCHAR(500) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'active' CHECK (status IN ('active','done','archived')),
  visibility VARCHAR(10) NOT NULL DEFAULT 'private' CHECK (visibility IN ('private','class')),
  done_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_tkp_learner (learner_id, status),
  CONSTRAINT fk_tkp_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
