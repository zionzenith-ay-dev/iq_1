-- IQSkool — Create table en_payouts
--
-- File:    database/migrations/162_create_en_payouts.sql
-- Phase:   4 · Step 4.x Ecosystem (year 2) (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for en_payouts).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS en_payouts (
  id CHAR(36) PRIMARY KEY,
  tutor_user_id CHAR(36) NOT NULL,
  source_type VARCHAR(10) NOT NULL,
  CONSTRAINT chk_en_payouts_source_type CHECK (source_type IN ('booking','royalty','adjustment')),
  source_id CHAR(36) NOT NULL,
  period CHAR(7) NOT NULL,
  amount_minor BIGINT NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'NGN',
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  CONSTRAINT chk_en_payouts_status CHECK (status IN ('pending','approved','paid','held')),
  paid_at DATETIME(3) NULL,
  provider_ref VARCHAR(100) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_payout_source (source_type, source_id, period),
  KEY ix_payout_tutor (tutor_user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
