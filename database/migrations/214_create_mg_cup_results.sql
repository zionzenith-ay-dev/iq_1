-- IQSkool — Create table mg_cup_results
--
-- File:    database/migrations/214_create_mg_cup_results.sql
-- Phase:   2 · Step 2.2 MindGames (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-02. Never edit after it has been applied; add a new migration instead.
--
-- Final Weekly Cup results per ISO week and age band: combined points from the three events (Q-Maths sprint, Word Grid
-- cup board, chess puzzles), the final place and the award for the top three (gold, silver, bronze). Written once when
-- the week closes (mg_cup_close_due()); ages 5–7 never see other learners' places (SG-05).

CREATE TABLE IF NOT EXISTS mg_cup_results (
  week CHAR(8) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  band VARCHAR(8) NOT NULL,
  org_id CHAR(36) NOT NULL,
  points INT NOT NULL,
  rank_pos INT NOT NULL,
  award VARCHAR(6) NULL CHECK (award IN ('gold','silver','bronze')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (week, learner_id),
  KEY ix_cup_band (week, band, rank_pos),
  CONSTRAINT fk_cup_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
