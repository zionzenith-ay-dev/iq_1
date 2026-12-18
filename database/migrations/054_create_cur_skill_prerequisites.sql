-- IQSkool — Create table cur_skill_prerequisites
--
-- File:    database/migrations/054_create_cur_skill_prerequisites.sql
-- Phase:   1 · Step 1.1 Curriculum, content and authoring studio (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Skill B needs skill A first. The app refuses links that would create a cycle. Table design: DATABASE.md §5.5.

CREATE TABLE IF NOT EXISTS cur_skill_prerequisites (
  skill_id CHAR(36) NOT NULL,
  prerequisite_id CHAR(36) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (skill_id, prerequisite_id),
  KEY ix_pre_reverse (prerequisite_id),
  CONSTRAINT ck_pre_self CHECK (skill_id <> prerequisite_id),
  CONSTRAINT fk_pre_skill FOREIGN KEY (skill_id) REFERENCES cur_skills(id) ON DELETE CASCADE,
  CONSTRAINT fk_pre_prereq FOREIGN KEY (prerequisite_id) REFERENCES cur_skills(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
