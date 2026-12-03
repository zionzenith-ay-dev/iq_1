-- IQSkool — Create table cur_skill_framework_map
--
-- File:    database/migrations/055_create_cur_skill_framework_map.sql
-- Phase:   1 · Step 1.1 Curriculum, content and authoring studio (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Where each skill sits in a national framework (NERDC, WAEC syllabus, Cambridge…): class level, term and the
-- framework's own reference, so a skill can be found by "JSS 2, term 1" and roadmaps follow the school calendar.

CREATE TABLE IF NOT EXISTS cur_skill_framework_map (
skill_id CHAR(36) NOT NULL,
  framework_code VARCHAR(20) NOT NULL,
  class_level VARCHAR(12) NOT NULL,
  term TINYINT NULL CHECK (term BETWEEN 1 AND 3),
  external_ref VARCHAR(60) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (skill_id, framework_code, class_level),
  KEY ix_sfm_level (framework_code, class_level, term),
  CONSTRAINT fk_sfm_skill FOREIGN KEY (skill_id) REFERENCES cur_skills (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
