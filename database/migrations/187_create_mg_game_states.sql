-- IQSkool — Create table mg_game_states
--
-- File:    database/migrations/187_create_mg_game_states.sql
-- Phase:   2 · Step 2.2 Realtime server and MindGames v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- The live position of a game against the computer: FEN, the moves so far ("e2e4 e7e5 …") and the learner's colour.
-- Server-authoritative: every move is checked by includes/games/chess_functions.php before it is stored.
-- Table design: docs/DATABASE.md §5.10.

CREATE TABLE IF NOT EXISTS mg_game_states (
  game_id CHAR(36) NOT NULL PRIMARY KEY,
  fen VARCHAR(100) NOT NULL,
  moves TEXT NOT NULL,
  learner_color CHAR(1) NOT NULL CHECK (learner_color IN ('w','b')),
  last_move VARCHAR(6) NULL,
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  CONSTRAINT fk_gs_game FOREIGN KEY (game_id) REFERENCES mg_games(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
