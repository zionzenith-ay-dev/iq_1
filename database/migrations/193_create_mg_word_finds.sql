-- IQSkool — Create table mg_word_finds
--
-- File:    database/migrations/193_create_mg_word_finds.sql
-- Phase:   3 · Step 3.3 More MindGames (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Words a learner found on a daily word-tile board (one row per word), so the board shows what they have and the
-- score can't be claimed twice. The word list lives in content/mindgames/words/ (reviewed, child-safe).

CREATE TABLE IF NOT EXISTS mg_word_finds (
  learner_id CHAR(36) NOT NULL,
  board_date DATE NOT NULL,
  word VARCHAR(16) NOT NULL,
  points SMALLINT NOT NULL,
  org_id CHAR(36) NOT NULL,
  found_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (learner_id, board_date, word)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
