-- IQSkool — Create table gm_xp_ledger
--
-- File:    database/migrations/083_create_gm_xp_ledger.sql
-- Phase:   1 · Step 1.4 Learner home, gamification and notifications (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- Append-only XP awards. One row per learning event (an_learning_events.id is the unique source_event_id), so XP is
-- idempotent and can be worked out again for past activity. Rules: includes/gamification_functions.php GM_XP_RULES.
-- Table design: docs/DATABASE.md §5.12.

CREATE TABLE IF NOT EXISTS gm_xp_ledger (
  id CHAR(36) NOT NULL PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  amount INT NOT NULL,
  reason VARCHAR(40) NOT NULL,
  source_event_id CHAR(36) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_xp_event (source_event_id),
  KEY ix_xp_learner (learner_id, created_at),
  CONSTRAINT fk_xp_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
