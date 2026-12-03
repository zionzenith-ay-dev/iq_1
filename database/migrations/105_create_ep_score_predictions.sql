-- IQSkool — Create table ep_score_predictions
--
-- File:    database/migrations/105_create_ep_score_predictions.sql
-- Phase:   2 · Step 2.1 ExamPrep and CBT simulator (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- A learner's predicted score for an exam, recomputed after each finished mock from their recent sittings (the last
-- three, newest weighted most). Shown on the mock report as a band, never as a promise.

CREATE TABLE IF NOT EXISTS ep_score_predictions (
learner_id CHAR(36) NOT NULL,
  exam_code VARCHAR(30) NOT NULL,
  org_id CHAR(36) NOT NULL,
  predicted_pct TINYINT UNSIGNED NOT NULL,
  band VARCHAR(10) NOT NULL CHECK (band IN ('ready','nearly','not_yet')),
  sittings TINYINT UNSIGNED NOT NULL,
  computed_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (learner_id, exam_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
