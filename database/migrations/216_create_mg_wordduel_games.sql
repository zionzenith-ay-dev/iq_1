-- IQSkool — Create table mg_wordduel_games
--
-- File:    database/migrations/216_create_mg_wordduel_games.sql
-- Phase:   2 · Step 2.2 MindGames (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- Word Duel (an original IQSkool word board game): a learner plays the computer on the 11 × 11 Word Grid board with
-- IQSkool's own bonus squares. board holds 121 characters ('.' = empty, row by row); rack and cpu_rack are each side's
-- tiles; bag holds the tiles still to draw. round counts completed rounds (one turn each); idle counts scoreless turns in
-- a row. result is set when the duel ends: won, lost or draw (as the learner sees it).

CREATE TABLE IF NOT EXISTS mg_wordduel_games (
  id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  org_id CHAR(36) NOT NULL,
  level VARCHAR(6) NOT NULL CHECK (level IN ('easy','medium','hard')),
  seed INT NOT NULL,
  board CHAR(121) NOT NULL,
  rack VARCHAR(7) NOT NULL,
  cpu_rack VARCHAR(7) NOT NULL,
  bag VARCHAR(120) NOT NULL,
  round TINYINT NOT NULL DEFAULT 0,
  score INT NOT NULL DEFAULT 0,
  cpu_score INT NOT NULL DEFAULT 0,
  idle TINYINT NOT NULL DEFAULT 0,
  status VARCHAR(10) NOT NULL DEFAULT 'active' CHECK (status IN ('active','finished')),
  result VARCHAR(5) NULL CHECK (result IN ('won','lost','draw')),
  started_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  finished_at DATETIME(3) NULL,
  PRIMARY KEY (id),
  KEY ix_wd_learner (learner_id, status),
  CONSTRAINT fk_wd_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
