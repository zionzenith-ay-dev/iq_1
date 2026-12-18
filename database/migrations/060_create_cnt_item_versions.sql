-- IQSkool — Create table cnt_item_versions
--
-- File:    database/migrations/060_create_cnt_item_versions.sql
-- Phase:   1 · Step 1.1 Curriculum, content and authoring studio (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Every saved version of an item. body = {"q": "...", "options": ["..."], "answer": 0, "hint": "...", "explain": "..."}
-- (the same shape as reviewed JSON practice questions). Deviation from DATABASE.md §5.5: the answer lives in body;
-- practice pages already keep answers on the server.

CREATE TABLE IF NOT EXISTS cnt_item_versions (
  item_id CHAR(36) NOT NULL,
  version INT NOT NULL,
  body JSON NOT NULL,
  created_by CHAR(36) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (item_id, version),
  CONSTRAINT fk_iv_item FOREIGN KEY (item_id) REFERENCES cnt_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
