-- IQSkool — Create table qf_events
--
-- File:    database/migrations/241_create_qf_events.sql
-- Phase:   0 · Step 0.6 Public website (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-14. Never edit after it has been applied; add a new migration instead.
--
-- Q-fit Academy events (chess and taekwondo club days, tournaments, gradings) for the Event Hub on /q-fit-academy and
-- /q-fit-academy/events (upcoming and archive). location is one of the two club sites (config/qfit.php: akobo, ui) or
-- 'online'. An event can link its Facebook album and YouTube video once it has happened. No events are seeded for real
-- use; the demo seed adds a few marked "(demo)". Table design: docs/DATABASE.md §5.16.

CREATE TABLE IF NOT EXISTS qf_events (
  id CHAR(36) PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  summary VARCHAR(500) NOT NULL DEFAULT '',
  programme VARCHAR(12) NOT NULL DEFAULT 'both' CHECK (programme IN ('chess','taekwondo','both')),
  location VARCHAR(12) NOT NULL CHECK (location IN ('akobo','ui','online')),
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NULL,
  photo_url VARCHAR(255) NOT NULL DEFAULT '',
  facebook_url VARCHAR(255) NOT NULL DEFAULT '',
  youtube_id VARCHAR(20) NOT NULL DEFAULT '',
  status VARCHAR(10) NOT NULL DEFAULT 'published' CHECK (status IN ('draft','published','cancelled')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_qfe_when (status, starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
