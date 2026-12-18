-- IQSkool — Create table mg_word_lists
--
-- File:    database/migrations/147_create_mg_word_lists.sql
-- Phase:   3 · Step 3.3 Q-Code, word-tile game, Q-Lang (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- Reviewed words for the word-tile game, by language and age band: only words a reviewer approved are playable,
-- and words unsuitable for children are never added. Built-in lists still come from content/mindgames/words/.

CREATE TABLE IF NOT EXISTS mg_word_lists (
id CHAR(36) NOT NULL PRIMARY KEY,
  language VARCHAR(10) NOT NULL,
  band VARCHAR(8) NOT NULL CHECK (band IN ('little','junior','teen','senior')),
  word VARCHAR(15) NOT NULL,
  reviewed_by CHAR(36) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_word (language, band, word)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
