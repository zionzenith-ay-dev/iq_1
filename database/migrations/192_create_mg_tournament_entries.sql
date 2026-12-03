-- IQSkool — Create table mg_tournament_entries
--
-- File:    database/migrations/192_create_mg_tournament_entries.sql
-- Phase:   2 · Step 2.2 MindGames (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- One entry per learner per tournament: started (the server clock starts), then submitted once with score and time.
-- Standings come from here (score descending, then milliseconds ascending).

CREATE TABLE IF NOT EXISTS mg_tournament_entries (
  tournament_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  org_id CHAR(36) NOT NULL,
  started_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  submitted_at DATETIME(3) NULL,
  score SMALLINT NULL,
  duration_ms INT NULL,
  PRIMARY KEY (tournament_id, learner_id),
  KEY ix_entry_rank (tournament_id, score, duration_ms),
  CONSTRAINT fk_te_tournament FOREIGN KEY (tournament_id) REFERENCES mg_tournaments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
