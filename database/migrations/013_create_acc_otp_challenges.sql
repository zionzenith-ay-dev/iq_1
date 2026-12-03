-- IQSkool — Create table acc_otp_challenges
--
-- File:    database/migrations/013_create_acc_otp_challenges.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for acc_otp_challenges).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS acc_otp_challenges (
  id CHAR(36) PRIMARY KEY,
  purpose VARCHAR(20) NOT NULL CHECK (purpose IN ('verify_phone','verify_email','login','reset','consent')),
  destination_hash BINARY(32) NOT NULL,
  channel VARCHAR(10) NOT NULL CHECK (channel IN ('sms','whatsapp','email')),
  code_hash VARCHAR(255) NOT NULL,
  attempts SMALLINT NOT NULL DEFAULT 0,
  expires_at DATETIME(3) NOT NULL,
  consumed_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_otp_dest (destination_hash, purpose, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
