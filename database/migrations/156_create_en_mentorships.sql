-- IQSkool — Create table en_mentorships
--
-- File:    database/migrations/156_create_en_mentorships.sql
-- Phase:   3 · Step 3.4 EdNet v2 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Mentoring between educators: a mentee asks a mentor who offers mentoring, with goals; the mentor accepts or
-- declines; either can end it. Completed mentoring adds CPD hours to both logs.

CREATE TABLE IF NOT EXISTS en_mentorships (
id CHAR(36) NOT NULL PRIMARY KEY,
  mentor_id CHAR(36) NOT NULL,
  mentee_id CHAR(36) NOT NULL,
  goals TEXT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'proposed' CHECK (status IN ('proposed','active','declined','completed','ended')),
  hours DECIMAL(5,2) NULL,
  started_on DATE NULL,
  ended_on DATE NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_ment_mentor (mentor_id, status),
  KEY ix_ment_mentee (mentee_id, status),
  CHECK (mentor_id <> mentee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
