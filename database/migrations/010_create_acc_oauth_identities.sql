-- IQSkool — Create table acc_oauth_identities
--
-- File:    database/migrations/010_create_acc_oauth_identities.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for acc_oauth_identities).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS acc_oauth_identities (
  id CHAR(36) PRIMARY KEY,
  user_id CHAR(36) NOT NULL,
  provider VARCHAR(20) NOT NULL,
  CONSTRAINT chk_acc_oauth_identities_provider CHECK (provider IN ('google','apple','microsoft','school_sso')),
  provider_subject VARCHAR(255) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_oauth (provider, provider_subject),
  CONSTRAINT fk_oauth_user FOREIGN KEY (user_id) REFERENCES acc_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
