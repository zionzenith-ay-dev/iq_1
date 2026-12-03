-- IQSkool — Create table ep_cbt_responses
--
-- File:    database/migrations/104_create_ep_cbt_responses.sql
-- Phase:   2 · Step 2.1 ExamPrep (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- Saved answers in a sitting, one row per question position (saving again overwrites — autosave is idempotent).
-- Table design: docs/DATABASE.md §5.8.

CREATE TABLE IF NOT EXISTS ep_cbt_responses (
  session_id CHAR(36) NOT NULL,
  position SMALLINT NOT NULL,
  item_ref VARCHAR(140) NOT NULL,
  given TINYINT NULL,
  flagged BOOLEAN NOT NULL DEFAULT FALSE,
  answered_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (session_id, position),
  CONSTRAINT fk_cbtr_session FOREIGN KEY (session_id) REFERENCES ep_cbt_sessions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
