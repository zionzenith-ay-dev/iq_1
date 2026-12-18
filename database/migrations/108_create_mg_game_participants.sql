-- IQSkool — Create table mg_game_participants
--
-- File:    database/migrations/108_create_mg_game_participants.sql
-- Phase:   2 · Step 2.2 Realtime server and MindGames v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for mg_game_participants).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS mg_game_participants (
  game_id CHAR(36) NOT NULL,
  seat TINYINT NOT NULL,
  learner_id CHAR(36) NULL,
  ai_level TINYINT NULL,
  score FLOAT NULL,
  rating_delta FLOAT NULL,
  PRIMARY KEY (game_id, seat),
  KEY ix_gp_learner (learner_id),
  CONSTRAINT fk_gp_game FOREIGN KEY (game_id) REFERENCES mg_games(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
