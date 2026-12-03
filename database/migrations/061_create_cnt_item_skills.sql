-- IQSkool — Create table cnt_item_skills
--
-- File:    database/migrations/061_create_cnt_item_skills.sql
-- Phase:   1 · Step 1.1 Curriculum, content and authoring studio (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Which skills a question practises (many-to-many). Two-way keys: questions for a skill (adaptive practice) and skills
-- for a question (mastery updates after an answer).

CREATE TABLE IF NOT EXISTS cnt_item_skills (
item_id CHAR(36) NOT NULL,
  skill_id CHAR(36) NOT NULL,
  weight TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (item_id, skill_id),
  KEY ix_is_skill (skill_id, item_id),
  CONSTRAINT fk_is_item FOREIGN KEY (item_id) REFERENCES cnt_items (id) ON DELETE CASCADE,
  CONSTRAINT fk_is_skill FOREIGN KEY (skill_id) REFERENCES cur_skills (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
