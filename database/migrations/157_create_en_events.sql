-- IQSkool — Create table en_events
--
-- File:    database/migrations/157_create_en_events.sql
-- Phase:   3 · Step 3.4 EdNet v2 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Webinars and in-person events for educators: when, how long, where (an https link or a venue), capacity and the
-- CPD hours attending earns. Sign-ups are in en_event_registrations.

CREATE TABLE IF NOT EXISTS en_events (
id CHAR(36) NOT NULL PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  summary VARCHAR(600) NOT NULL,
  host VARCHAR(120) NOT NULL,
  starts_at DATETIME(3) NOT NULL,
  minutes SMALLINT NOT NULL DEFAULT 60,
  location VARCHAR(255) NOT NULL,
  online TINYINT(1) NOT NULL DEFAULT 1,
  capacity SMALLINT NULL,
  cpd_hours DECIMAL(4,2) NOT NULL DEFAULT 1.00,
  status VARCHAR(10) NOT NULL DEFAULT 'scheduled' CHECK (status IN ('scheduled','cancelled','held')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_ev_when (status, starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
