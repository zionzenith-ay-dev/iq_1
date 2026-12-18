-- IQSkool — Create table mg_ratings
--
-- File:    database/migrations/106_create_mg_ratings.sql
-- Phase:   2 · Step 2.2 Realtime server and MindGames v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for mg_ratings).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS mg_ratings (
  learner_id CHAR(36) NOT NULL,
  pool VARCHAR(20) NOT NULL,
  rating FLOAT NOT NULL DEFAULT 1200,
  rd FLOAT NOT NULL DEFAULT 350,
  volatility FLOAT NOT NULL DEFAULT 0.06,
  games INT NOT NULL DEFAULT 0,
  peak_rating FLOAT NOT NULL DEFAULT 1200,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (learner_id, pool),
  KEY ix_rating_pool (pool, rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
