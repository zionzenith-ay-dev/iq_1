-- IQSkool — Create table mg_wordduel_moves
--
-- File:    database/migrations/217_create_mg_wordduel_moves.sql
-- Phase:   2 · Step 2.2 MindGames (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- Each turn of a Word Duel, by the learner ('me') or the computer ('cpu'): the word played (or a swap or pass), where
-- it went and the points it scored. ply numbers turns from 1 in play order.

CREATE TABLE IF NOT EXISTS mg_wordduel_moves (
  game_id CHAR(36) NOT NULL,
  ply SMALLINT NOT NULL,
  who VARCHAR(3) NOT NULL CHECK (who IN ('me','cpu')),
  kind VARCHAR(5) NOT NULL CHECK (kind IN ('play','swap','pass')),
  word VARCHAR(11) NULL,
  row_no TINYINT NULL,
  col_no TINYINT NULL,
  dir CHAR(1) NULL CHECK (dir IN ('a','d')),
  points INT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (game_id, ply),
  CONSTRAINT fk_wdm_game FOREIGN KEY (game_id) REFERENCES mg_wordduel_games (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
