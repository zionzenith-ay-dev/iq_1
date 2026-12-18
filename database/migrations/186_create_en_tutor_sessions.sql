-- IQSkool — Create table en_tutor_sessions
--
-- File:    database/migrations/186_create_en_tutor_sessions.sql
-- Phase:   4 · Step 4.x Tutor marketplace (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Live tutoring sessions inside an active booking (en_bookings): scheduled by the tutor, completed with notes and
-- homework, cancelled by the tutor or guardian, and rated (1–5) by the guardian afterwards. Times are UTC.
-- Table design: docs/DATABASE.md §5.11.

CREATE TABLE IF NOT EXISTS en_tutor_sessions (
  id CHAR(36) PRIMARY KEY,
  booking_id CHAR(36) NOT NULL,
  tutor_user_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  starts_at DATETIME(3) NOT NULL,
  minutes SMALLINT NOT NULL CHECK (minutes BETWEEN 15 AND 180),
  topic VARCHAR(160) NOT NULL,
  meeting_link VARCHAR(300) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'scheduled' CHECK (status IN ('scheduled','completed','cancelled','missed')),
  tutor_notes VARCHAR(1000) NULL,
  homework VARCHAR(500) NULL,
  cancelled_by CHAR(36) NULL,
  cancel_reason VARCHAR(300) NULL,
  rating TINYINT NULL CHECK (rating BETWEEN 1 AND 5),
  review VARCHAR(500) NULL,
  rated_by CHAR(36) NULL,
  rated_at DATETIME(3) NULL,
  completed_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_ts_tutor (tutor_user_id, starts_at),
  KEY ix_ts_learner (learner_id, starts_at),
  KEY ix_ts_booking (booking_id),
  CONSTRAINT fk_ts_booking FOREIGN KEY (booking_id) REFERENCES en_bookings(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
