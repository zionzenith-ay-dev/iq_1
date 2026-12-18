-- IQSkool — Create table mg_wordgrid_moves
--
-- File:    database/migrations/213_create_mg_wordgrid_moves.sql
-- Phase:   2 · Step 2.2 MindGames (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-02. Never edit after it has been applied; add a new migration instead.
--
-- Each turn of a Word Grid game: the word played (or a swap/pass), where it went and the points it scored.

CREATE TABLE IF NOT EXISTS mg_wordgrid_moves (
  game_id CHAR(36) NOT NULL,
  turn TINYINT NOT NULL,
  kind VARCHAR(6) NOT NULL CHECK (kind IN ('play','swap')),
  word VARCHAR(11) NULL,
  row_no TINYINT NULL,
  col_no TINYINT NULL,
  dir CHAR(1) NULL CHECK (dir IN ('a','d')),
  points INT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (game_id, turn),
  CONSTRAINT fk_wgm_game FOREIGN KEY (game_id) REFERENCES mg_wordgrid_games (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
