-- IQSkool — Create table en_mentor_sessions
--
-- File:    database/migrations/226_create_en_mentor_sessions.sql
-- Phase:   4 · Step 4.x EdNet marketplace — escrow and mentoring (docs/billing.md §9e–9f, docs/paystack-integration.md)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- One-to-one mentoring sessions inside a subscription. The minutes scheduled can never exceed the minutes bought;
-- completing a session (with notes) releases its minutes from escrow after the family's dispute window.

CREATE TABLE IF NOT EXISTS en_mentor_sessions (
  id CHAR(36) NOT NULL,
  subscription_id CHAR(36) NOT NULL,
  tutor_user_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  starts_at DATETIME(3) NOT NULL,
  minutes SMALLINT NOT NULL CHECK (minutes BETWEEN 15 AND 180),
  topic VARCHAR(160) NOT NULL,
  meeting_link VARCHAR(300) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'scheduled' CHECK (status IN ('scheduled','completed','cancelled')),
  notes VARCHAR(1000) NULL,
  cancelled_by CHAR(36) NULL,
  completed_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  KEY ix_mentor_session_tutor (tutor_user_id, starts_at),
  KEY ix_mentor_session_sub (subscription_id),
  CONSTRAINT fk_mentor_session_sub FOREIGN KEY (subscription_id) REFERENCES en_mentor_subscriptions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
