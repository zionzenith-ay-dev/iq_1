-- IQSkool — Create table en_time_saved_log
--
-- File:    database/migrations/128_create_en_time_saved_log.sql
-- Phase:   2 · Step 2.4 EdNet v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Minutes a teacher saved with a tool (worksheet builder, report-comment drafts, lesson plans from a topic), shown on
-- their growth page. Estimates per use, set in code.

CREATE TABLE IF NOT EXISTS en_time_saved_log (
id CHAR(36) NOT NULL PRIMARY KEY,
  educator_id CHAR(36) NOT NULL,
  tool VARCHAR(30) NOT NULL,
  minutes_saved INT NOT NULL,
  occurred_on DATE NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_ts_educator (educator_id, occurred_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
