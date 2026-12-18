-- IQSkool — Create table en_mentor_offers
--
-- File:    database/migrations/224_create_en_mentor_offers.sql
-- Phase:   4 · Step 4.x EdNet marketplace — escrow and mentoring (docs/billing.md §9e–9f, docs/paystack-integration.md)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- An approved mentor's mentoring programme: who it is for, the hourly rate (higher than standard tutoring, within the
-- configured band) and the session length. Families buy a number of hours per month for 1 or 3 months.

CREATE TABLE IF NOT EXISTS en_mentor_offers (
  id CHAR(36) NOT NULL,
  tutor_user_id CHAR(36) NOT NULL,
  title VARCHAR(120) NOT NULL,
  audience VARCHAR(16) NOT NULL CHECK (audience IN ('special_needs','gifted','exam_intensive','career','study_skills')),
  subject VARCHAR(60) NULL,
  description VARCHAR(1500) NOT NULL,
  hourly_rate_minor BIGINT NOT NULL CHECK (hourly_rate_minor > 0),
  session_minutes SMALLINT NOT NULL DEFAULT 60 CHECK (session_minutes IN (30,45,60,90,120)),
  max_mentees SMALLINT NOT NULL DEFAULT 5,
  status VARCHAR(8) NOT NULL DEFAULT 'open' CHECK (status IN ('open','paused','closed')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  KEY ix_mentor_offer_tutor (tutor_user_id, status),
  KEY ix_mentor_offer_audience (status, audience)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
