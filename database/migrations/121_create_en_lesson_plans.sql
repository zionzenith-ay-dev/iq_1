-- IQSkool — Create table en_lesson_plans
--
-- File:    database/migrations/121_create_en_lesson_plans.sql
-- Phase:   2 · Step 2.4 EdNet v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- An educator's lesson plans. body JSON holds the template sections (objectives, starter, main, assessment,
-- differentiation, resources, homework). source = the StudyMate topic a plan was started from ("<level>/<subject>/<topic>").
-- ai_assisted stays false until the self-hosted AI draft (step 2.3).
-- Table design: docs/DATABASE.md §5.11.

CREATE TABLE IF NOT EXISTS en_lesson_plans (
  id CHAR(36) NOT NULL PRIMARY KEY,
  educator_id CHAR(36) NOT NULL,
  org_id CHAR(36) NULL,
  framework_code VARCHAR(20) NULL,
  class_level VARCHAR(20) NULL,
  subject VARCHAR(40) NULL,
  topic VARCHAR(200) NOT NULL,
  minutes SMALLINT NOT NULL DEFAULT 40,
  body JSON NOT NULL,
  source VARCHAR(140) NULL,
  ai_assisted BOOLEAN NOT NULL DEFAULT FALSE,
  shared BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_lp_educator (educator_id, updated_at),
  KEY ix_lp_shared (shared, class_level, subject),
  CONSTRAINT fk_lp_educator FOREIGN KEY (educator_id) REFERENCES acc_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
