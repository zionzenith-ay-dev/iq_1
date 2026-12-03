-- IQSkool — Create table acc_learner_logins
--
-- File:    database/migrations/011_create_acc_learner_logins.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for acc_learner_logins).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS acc_learner_logins (
  learner_id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  method VARCHAR(10) NOT NULL CHECK (method IN ('pin','picture','password','sso')),
  username VARCHAR(60) NULL,
  secret_hash VARCHAR(255) NOT NULL,
  failed_attempts SMALLINT NOT NULL DEFAULT 0,
  locked_until DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_learner_username (org_id, username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
