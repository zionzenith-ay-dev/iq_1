-- IQSkool — Create table mg_puzzle_attempts
--
-- File:    database/migrations/110_create_mg_puzzle_attempts.sql
-- Phase:   2 · Step 2.2 Realtime server and MindGames v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- Each learner's tries at a puzzle and when they first solved it.
-- Table design: docs/DATABASE.md §5.10.

CREATE TABLE IF NOT EXISTS mg_puzzle_attempts (
  learner_id CHAR(36) NOT NULL,
  puzzle_code VARCHAR(40) NOT NULL,
  org_id CHAR(36) NOT NULL,
  attempts SMALLINT NOT NULL DEFAULT 0,
  solved_at DATETIME(3) NULL,
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (learner_id, puzzle_code),
  CONSTRAINT fk_pa_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_pa_puzzle FOREIGN KEY (puzzle_code) REFERENCES mg_puzzles(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
