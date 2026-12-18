-- IQSkool — Create table cur_skills
--
-- File:    database/migrations/053_create_cur_skills.sql
-- Phase:   1 · Step 1.1 Curriculum, content and authoring studio (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- The skill graph, per StudyMate subject. Authors add skills (optionally tied to a topic) and prerequisites in
-- /author/skills. Deviation from DATABASE.md §5.5: keyed by level and subject codes (as the rest of StudyMate is
-- today), English title as text (translations come with step 4.x), code unique within a subject.

CREATE TABLE IF NOT EXISTS cur_skills (
  id CHAR(36) NOT NULL PRIMARY KEY,
  level_code VARCHAR(20) NOT NULL,
  subject_code VARCHAR(40) NOT NULL,
  code VARCHAR(80) NOT NULL,
  title VARCHAR(200) NOT NULL,
  topic_code VARCHAR(60) NULL,
  description VARCHAR(500) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  created_by CHAR(36) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_skill_code (level_code, subject_code, code),
  KEY ix_skill_topic (level_code, subject_code, topic_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
