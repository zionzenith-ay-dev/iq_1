-- IQSkool — Create table en_etutor_lessons
--
-- File:    database/migrations/208_create_en_etutor_lessons.sql
-- Phase:   2 · Step 2.4 EdNet v1 — eTutor (docs/a0_dev.md, docs/CLIENT_REQUIREMENTS.md FR-EN-15–17)
--
-- STATUS:  Written 2026-12-02. Never edit after it has been applied; add a new migration instead.
--
-- The live classroom: each lesson of a direct eTutoring class. Scheduled by the educator (at most lessons_per_month a
-- month that are not cancelled), started (live: learners can join the room), then completed with notes and homework, or
-- cancelled with a reason. Times are stored in UTC.

CREATE TABLE IF NOT EXISTS en_etutor_lessons (
  id CHAR(36) NOT NULL,
  offer_id CHAR(36) NOT NULL,
  educator_user_id CHAR(36) NOT NULL,
  starts_at DATETIME(3) NOT NULL,
  minutes SMALLINT NOT NULL,
  topic VARCHAR(160) NOT NULL,
  room_url VARCHAR(255) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'scheduled' CHECK (status IN ('scheduled','live','completed','cancelled')),
  started_at DATETIME(3) NULL,
  ended_at DATETIME(3) NULL,
  notes TEXT NULL,
  homework TEXT NULL,
  cancel_reason VARCHAR(255) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  KEY ix_etl_offer_time (offer_id, starts_at),
  KEY ix_etl_educator_time (educator_user_id, starts_at),
  CONSTRAINT fk_etles_offer FOREIGN KEY (offer_id) REFERENCES en_etutor_offers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
