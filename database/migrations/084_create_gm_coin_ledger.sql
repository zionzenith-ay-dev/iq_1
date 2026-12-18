-- IQSkool — Create table gm_coin_ledger
--
-- File:    database/migrations/084_create_gm_coin_ledger.sql
-- Phase:   1 · Step 1.4 Learner home, gamification, notifications (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Coins: earned for learning (never bought — no payments for in-game currency, SG-09) and spent on avatar items.
-- Insert-only ledger; the balance is the sum. One award per source event.

CREATE TABLE IF NOT EXISTS gm_coin_ledger (
id CHAR(36) NOT NULL PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  amount INT NOT NULL,
  reason VARCHAR(40) NOT NULL,
  source_ref VARCHAR(80) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_coin_source (learner_id, source_ref),
  KEY ix_coin_learner (learner_id, created_at),
  CONSTRAINT fk_coin_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
