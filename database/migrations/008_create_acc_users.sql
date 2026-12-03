-- IQSkool — Create table acc_users
--
-- File:    database/migrations/008_create_acc_users.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for acc_users).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS acc_users (
  id CHAR(36) PRIMARY KEY,
  email VARCHAR(254) NULL,
  phone_enc VARBINARY(255) NULL,
  phone_hash BINARY(32) NULL,
  display_name VARCHAR(120) NOT NULL,
  locale VARCHAR(10) NOT NULL DEFAULT 'en-NG',
  country CHAR(2) NOT NULL DEFAULT 'NG',
  role_primary VARCHAR(20) NOT NULL CHECK (role_primary IN ('guardian','teacher','school_admin','tutor','judge','creator','sponsor','learner','staff')),
  status VARCHAR(10) NOT NULL DEFAULT 'active',
  CONSTRAINT chk_acc_users_status CHECK (status IN ('active','locked','deleted')),
  email_verified_at DATETIME(3) NULL,
  phone_verified_at DATETIME(3) NULL,
  last_login_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_phone (phone_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
