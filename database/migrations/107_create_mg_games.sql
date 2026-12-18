-- IQSkool — Create table mg_games
--
-- File:    database/migrations/107_create_mg_games.sql
-- Phase:   2 · Step 2.2 Realtime server and MindGames v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for mg_games).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS mg_games (
  id CHAR(36) PRIMARY KEY,
  title VARCHAR(8) NOT NULL CHECK (title IN ('chess','words','qcode','qmaths','qlang')),
  mode VARCHAR(12) NOT NULL CHECK (mode IN ('vs_ai','casual','rated','tournament','daily','puzzle')),
  time_control VARCHAR(12) NULL,
  tournament_id CHAR(36) NULL,
  result VARCHAR(20) NULL,
  log_ref VARCHAR(255) NOT NULL DEFAULT '',
  started_at DATETIME(3) NOT NULL,
  finished_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_games_started (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
