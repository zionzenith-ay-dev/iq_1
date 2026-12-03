-- IQSkool — Create table mg_tournament_pairings
--
-- File:    database/migrations/112_create_mg_tournament_pairings.sql
-- Phase:   2 · Step 2.2 Realtime server and MindGames v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- Who plays whom in each round of a knockout or Swiss tournament (chess arena, Q-Maths duels), the game that was played
-- and the result. Byes have no second player. Filled by the tournament scheduler once games between learners run on the
-- realtime server (step 2.2).

CREATE TABLE IF NOT EXISTS mg_tournament_pairings (
id CHAR(36) NOT NULL PRIMARY KEY,
  tournament_id CHAR(36) NOT NULL,
  round TINYINT UNSIGNED NOT NULL,
  board SMALLINT UNSIGNED NOT NULL,
  player_a CHAR(36) NOT NULL,
  player_b CHAR(36) NULL,
  game_id CHAR(36) NULL,
  result VARCHAR(8) NULL CHECK (result IN ('a','b','draw','bye','forfeit')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_pair_board (tournament_id, round, board),
  KEY ix_pair_player_a (player_a),
  KEY ix_pair_player_b (player_b),
  CONSTRAINT fk_pair_tournament FOREIGN KEY (tournament_id) REFERENCES mg_tournaments (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
