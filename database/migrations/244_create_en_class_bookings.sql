-- IQSkool — Create table en_class_bookings
--
-- File:    database/migrations/244_create_en_class_bookings.sql
-- Phase:   0 · Step 0.6 Public website (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-14. Never edit after it has been applied; add a new migration instead.
--
-- Tutor bookings from /get-a-tutor: a parent, guardian or adult learner asks for a tutor for one special class
-- (subject × student category × mode), billed per hour. The hourly rate is copied from en_class_rates when the booking
-- is made, and total_minor = hourly_rate_minor × hours_per_week × weeks is worked out on the server. Status starts at
-- 'requested'; the tutoring team matches a tutor and confirms. No payment is taken on the page yet. reference is
-- shown to the family (TB-XXXXXX). user_id is set when the person was signed in. Table design: docs/DATABASE.md §5.11.

CREATE TABLE IF NOT EXISTS en_class_bookings (
  id CHAR(36) PRIMARY KEY,
  reference VARCHAR(12) NOT NULL,
  user_id CHAR(36) NULL,
  subject_code VARCHAR(20) NOT NULL,
  category VARCHAR(12) NOT NULL,
  mode VARCHAR(8) NOT NULL,
  hours_per_week TINYINT UNSIGNED NOT NULL CHECK (hours_per_week BETWEEN 1 AND 10),
  weeks TINYINT UNSIGNED NOT NULL CHECK (weeks BETWEEN 1 AND 24),
  hourly_rate_minor INT UNSIGNED NOT NULL,
  total_minor INT UNSIGNED NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'NGN',
  student_name VARCHAR(120) NOT NULL,
  contact_name VARCHAR(120) NOT NULL,
  contact_email VARCHAR(254) NOT NULL,
  contact_phone VARCHAR(30) NOT NULL,
  area VARCHAR(160) NOT NULL DEFAULT '',
  preferred_times VARCHAR(160) NOT NULL DEFAULT '',
  notes VARCHAR(1000) NOT NULL DEFAULT '',
  status VARCHAR(12) NOT NULL DEFAULT 'requested' CHECK (status IN ('requested','confirmed','cancelled','completed')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_ecb_reference (reference),
  KEY ix_ecb_status (status, created_at),
  KEY ix_ecb_user (user_id),
  CONSTRAINT fk_ecb_rate FOREIGN KEY (subject_code, category, mode) REFERENCES en_class_rates(subject_code, category, mode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
