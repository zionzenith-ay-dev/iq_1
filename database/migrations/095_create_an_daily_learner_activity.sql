-- IQSkool — Create table an_daily_learner_activity
--
-- File:    database/migrations/095_create_an_daily_learner_activity.sql
-- Phase:   1 · Step 1.4 Learner home, gamification, notifications (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- One row per learner per day (Lagos date) built nightly from an_learning_events by scripts/analytics-nightly.php:
-- minutes, events, questions and correct answers per module. Home pages, parent reports and school dashboards read
-- this instead of scanning events. Keyed by the pseudonymous id, like the events.

CREATE TABLE IF NOT EXISTS an_daily_learner_activity (
activity_date DATE NOT NULL,
  subject_pseudo_id CHAR(36) NOT NULL,
  org_id CHAR(36) NOT NULL,
  module VARCHAR(10) NOT NULL,
  minutes INT NOT NULL DEFAULT 0,
  events INT NOT NULL DEFAULT 0,
  questions INT NOT NULL DEFAULT 0,
  correct INT NOT NULL DEFAULT 0,
  PRIMARY KEY (subject_pseudo_id, activity_date, module),
  KEY ix_dla_org (org_id, activity_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
