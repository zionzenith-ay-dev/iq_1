-- IQSkool — Create table en_resources
--
-- File:    database/migrations/119_create_en_resources.sql
-- Phase:   2 · Step 2.4 EdNet v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- Teaching resources contributed by educators or schools (IQSkool worksheets are generated from reviewed StudyMate
-- content, so they need no rows). A shared lesson plan becomes a 'lesson_plan' resource pointing at it (ref).
-- Table design: docs/DATABASE.md §5.11.

CREATE TABLE IF NOT EXISTS en_resources (
  id CHAR(36) NOT NULL PRIMARY KEY,
  owner_type VARCHAR(8) NOT NULL CHECK (owner_type IN ('iqskool','educator','school')),
  owner_id CHAR(36) NULL,
  org_id CHAR(36) NULL,
  kind VARCHAR(16) NOT NULL CHECK (kind IN ('lesson_plan','scheme_of_work','lesson_note','worksheet','slides','rubric','question_set','video','lab')),
  title VARCHAR(200) NOT NULL,
  summary VARCHAR(500) NULL,
  ref VARCHAR(140) NULL,
  framework_code VARCHAR(20) NULL,
  class_level VARCHAR(20) NULL,
  subject VARCHAR(40) NULL,
  term TINYINT NULL,
  week TINYINT NULL,
  licence VARCHAR(20) NOT NULL DEFAULT 'cc-by-4.0',
  current_version INT NOT NULL DEFAULT 1,
  status VARCHAR(10) NOT NULL DEFAULT 'published' CHECK (status IN ('draft','in_review','published','removed')),
  rating_avg FLOAT NULL,
  rating_count INT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_res_browse (status, class_level, subject, kind),
  UNIQUE KEY uq_res_ref (owner_type, kind, ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
