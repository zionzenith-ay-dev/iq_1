-- IQSkool — Create table cnt_lesson_versions
--
-- File:    database/migrations/058_create_cnt_lesson_versions.sql
-- Phase:   1 · Step 1.1 Curriculum, content and authoring studio (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Every saved version of a lesson. body = {"intro": "...", "sections": [{"heading": "...", "body": ["..."]}],
-- "low_data": "..."} — the same shape as the reviewed JSON lessons in content/studymate.

CREATE TABLE IF NOT EXISTS cnt_lesson_versions (
  lesson_id CHAR(36) NOT NULL,
  version INT NOT NULL,
  body JSON NOT NULL,
  created_by CHAR(36) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (lesson_id, version),
  CONSTRAINT fk_lv_lesson FOREIGN KEY (lesson_id) REFERENCES cnt_lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
