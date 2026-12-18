-- IQSkool — Create table en_event_registrations
--
-- File:    database/migrations/197_create_en_event_registrations.sql
-- Phase:   3 · Step 3.4 EdNet v2 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- Who signed up for an educator event, and whether they attended (which adds the event's CPD hours to their log).

CREATE TABLE IF NOT EXISTS en_event_registrations (
  event_id CHAR(36) NOT NULL,
  educator_id CHAR(36) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'registered' CHECK (status IN ('registered','cancelled','attended')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (event_id, educator_id),
  KEY ix_er_educator (educator_id, status),
  CONSTRAINT fk_er_event FOREIGN KEY (event_id) REFERENCES en_events (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
