-- IQSkool — Create table cnt_item_exam_tags
--
-- File:    database/migrations/062_create_cnt_item_exam_tags.sql
-- Phase:   1 · Step 1.1 Curriculum, content and authoring studio (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Exams a question is suitable for (for example waec, bece, jamb-utme), so mocks can draw questions by exam.

CREATE TABLE IF NOT EXISTS cnt_item_exam_tags (
item_id CHAR(36) NOT NULL,
  exam_tag VARCHAR(40) NOT NULL,
  PRIMARY KEY (item_id, exam_tag),
  KEY ix_iet_tag (exam_tag, item_id),
  CONSTRAINT fk_iet_item FOREIGN KEY (item_id) REFERENCES cnt_items (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
