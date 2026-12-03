-- IQSkool — Create table an_learning_events
--
-- File:    database/migrations/094_create_an_learning_events.sql
-- Phase:   1 · Step 1.4 Learner home, gamification, notifications (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for an_learning_events).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS an_learning_events (
  id CHAR(36) NOT NULL,
  event_time DATETIME(3) NOT NULL,
  org_id CHAR(36) NOT NULL,
  subject_pseudo_id CHAR(36) NOT NULL,
  band VARCHAR(8) NOT NULL,
  country CHAR(2) NOT NULL DEFAULT 'NG',
  module VARCHAR(10) NOT NULL CHECK (module IN ('studymate','techkids','examprep','olympiad','mindgames','ednet','library')),
  verb VARCHAR(20) NOT NULL,
  object_type VARCHAR(20) NOT NULL,
  object_id VARCHAR(60) NOT NULL,
  success BOOLEAN NULL,
  score FLOAT NULL,
  duration_ms INT NULL,
  device_class VARCHAR(10) NULL,
  network_type VARCHAR(10) NULL,
  props JSON NULL,
  PRIMARY KEY (id, event_time),
  KEY ix_ev_subject_time (subject_pseudo_id, event_time),
  KEY ix_ev_org_time (org_id, event_time),
  KEY ix_ev_module (module, verb, event_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
PARTITION BY RANGE COLUMNS (event_time) (
  PARTITION p2026 VALUES LESS THAN ('2027-01-01'),
  PARTITION p2027_h1 VALUES LESS THAN ('2027-07-01'),
  PARTITION p2027_h2 VALUES LESS THAN ('2028-01-01'),
  PARTITION pmax VALUES LESS THAN (MAXVALUE)
);
