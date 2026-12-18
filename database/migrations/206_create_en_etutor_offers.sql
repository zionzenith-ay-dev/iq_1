-- IQSkool — Create table en_etutor_offers
--
-- File:    database/migrations/206_create_en_etutor_offers.sql
-- Phase:   2 · Step 2.4 EdNet v1 — eTutor (docs/a0_dev.md, docs/CLIENT_REQUIREMENTS.md FR-EN-15–17)
--
-- STATUS:  Written 2026-12-02. Never edit after it has been applied; add a new migration instead.
--
-- A direct eTutoring class an educator sells to their own students: a monthly price for a fixed number of live lessons
-- a month, with a class size limit and the meeting room learners join. Status: draft, open (taking subscribers), closed.

CREATE TABLE IF NOT EXISTS en_etutor_offers (
  id CHAR(36) NOT NULL,
  educator_user_id CHAR(36) NOT NULL,
  title VARCHAR(120) NOT NULL,
  subject VARCHAR(60) NOT NULL,
  level_code VARCHAR(20) NOT NULL,
  description TEXT NULL,
  lessons_per_month TINYINT NOT NULL,
  lesson_minutes SMALLINT NOT NULL,
  monthly_price_minor BIGINT NOT NULL,
  max_students SMALLINT NOT NULL,
  room_url VARCHAR(255) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','open','closed')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  KEY ix_eto_educator (educator_user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
