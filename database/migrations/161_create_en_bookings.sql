-- IQSkool — Create table en_bookings
--
-- File:    database/migrations/161_create_en_bookings.sql
-- Phase:   4 · Step 4.x Ecosystem (year 2) (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for en_bookings).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS en_bookings (
  id CHAR(36) PRIMARY KEY,
  tutor_user_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  guardian_user_id CHAR(36) NOT NULL,
  org_id CHAR(36) NOT NULL,
  exam_code VARCHAR(30) NOT NULL,
  subject VARCHAR(60) NULL,
  tenure_months TINYINT NOT NULL CHECK (tenure_months IN (3,6)),
  sessions_per_week TINYINT NOT NULL DEFAULT 2,
  monthly_rate_minor BIGINT NOT NULL,
  total_minor BIGINT NOT NULL,
  platform_fee_bps INT NOT NULL,
  invoice_id CHAR(36) NULL,
  starts_on DATE NULL,
  ends_on DATE NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'pending_payment' CHECK (status IN ('pending_payment','active','completed','cancelled')),
  notes VARCHAR(500) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_booking_tutor (tutor_user_id, status),
  KEY ix_booking_learner (learner_id),
  KEY ix_booking_invoice (invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
