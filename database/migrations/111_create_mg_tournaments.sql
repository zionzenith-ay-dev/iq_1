-- IQSkool — Create table mg_tournaments
--
-- File:    database/migrations/111_create_mg_tournaments.sql
-- Phase:   2 · Step 2.2 MindGames (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Tournaments. Today: a weekly Q-Maths sprint per age band (ten questions from a shared seed, one attempt, ranked by
-- score then time; ages 5–7 see only their own result). Live chess tournaments with pairings arrive with the
-- realtime server (mg_tournament_pairings). Deviation from DATABASE.md: kind and seed columns added.

CREATE TABLE IF NOT EXISTS mg_tournaments (
  id CHAR(36) NOT NULL PRIMARY KEY,
  code VARCHAR(40) NOT NULL,
  title VARCHAR(160) NOT NULL,
  kind VARCHAR(16) NOT NULL CHECK (kind IN ('qmaths_sprint','chess_arena')),
  band VARCHAR(8) NOT NULL CHECK (band IN ('little','junior','teen','senior')),
  seed INT NOT NULL,
  starts_at DATETIME(3) NOT NULL,
  ends_at DATETIME(3) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_tournament_code (code, band),
  KEY ix_tournament_time (band, ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
