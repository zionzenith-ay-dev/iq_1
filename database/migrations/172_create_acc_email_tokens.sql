-- IQSkool — Single-use email tokens (verify email, reset password, guardian consent)
--
-- File:    database/migrations/172_create_acc_email_tokens.sql
-- Phase:   0 · Step 0.7 Authentication and consent (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
-- Spec:    docs/auth-guide.md · docs/roles.md

CREATE TABLE IF NOT EXISTS acc_email_tokens (
  id CHAR(36) PRIMARY KEY,
  purpose VARCHAR(16) NOT NULL CHECK (purpose IN ('verify_email','reset_password','guardian_consent')),
  user_id CHAR(36) NOT NULL,
  email VARCHAR(254) NOT NULL,
  token_hash BINARY(32) NOT NULL,
  expires_at DATETIME(3) NOT NULL,
  used_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_email_token (token_hash),
  KEY ix_email_token_user (user_id, purpose),
  CONSTRAINT fk_et_user FOREIGN KEY (user_id) REFERENCES acc_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
