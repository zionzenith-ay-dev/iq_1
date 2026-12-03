-- IQSkool — Create table mg_wordgrid_games
--
-- File:    database/migrations/212_create_mg_wordgrid_games.sql
-- Phase:   2 · Step 2.2 MindGames (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-02. Never edit after it has been applied; add a new migration instead.
--
-- Word Grid (an original IQSkool board game): a learner builds words across and down an 11 × 11 grid from a rack of
-- seven tiles, crossing the words already on the board. board holds 121 characters ('.' = empty, row by row); bag holds
-- the tiles still to draw. mode 'cup' is the week's Weekly Cup board (same seed for everyone in the band, one per
-- learner per week); 'practice' games are unlimited.

CREATE TABLE IF NOT EXISTS mg_wordgrid_games (
  id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  org_id CHAR(36) NOT NULL,
  mode VARCHAR(10) NOT NULL CHECK (mode IN ('practice','cup')),
  week CHAR(8) NULL,
  band VARCHAR(8) NOT NULL,
  seed INT NOT NULL,
  board CHAR(121) NOT NULL,
  rack VARCHAR(7) NOT NULL,
  bag VARCHAR(120) NOT NULL,
  turn TINYINT NOT NULL DEFAULT 0,
  score INT NOT NULL DEFAULT 0,
  status VARCHAR(10) NOT NULL DEFAULT 'active' CHECK (status IN ('active','finished')),
  started_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  finished_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wg_cup (learner_id, mode, week),
  KEY ix_wg_learner (learner_id, status),
  KEY ix_wg_week (week, band, mode),
  CONSTRAINT fk_wg_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
