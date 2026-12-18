-- IQSkool — Create table mg_quest_progress
--
-- File:    database/migrations/146_create_mg_quest_progress.sql
-- Phase:   2 · Step 2.2 Realtime server and MindGames v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- Best result per learner per quest level. level_code like "qmaths:add:3" (Q-Maths levels are generated, so they have no
-- mg_quest_levels row; authored Q-Code levels arrive with step 3.3). A level opens when the one before has a star.
-- Table design: docs/DATABASE.md §5.10.

CREATE TABLE IF NOT EXISTS mg_quest_progress (
  learner_id CHAR(36) NOT NULL,
  level_code VARCHAR(60) NOT NULL,
  org_id CHAR(36) NOT NULL,
  stars TINYINT NOT NULL DEFAULT 0 CHECK (stars BETWEEN 0 AND 3),
  best_score SMALLINT NOT NULL DEFAULT 0,
  attempts SMALLINT NOT NULL DEFAULT 0,
  completed_at DATETIME(3) NULL,
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (learner_id, level_code),
  CONSTRAINT fk_qp_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
