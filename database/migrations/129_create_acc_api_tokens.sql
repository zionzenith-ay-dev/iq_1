-- IQSkool — Create table acc_api_tokens
--
-- File:    database/migrations/129_create_acc_api_tokens.sql
-- Phase:   2 · Step 2.6 App and partner API foundation (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-20. Never edit after it has been applied; add a new migration instead.
--
-- App tokens for adults (Android wrapper, personal scripts) and, later, organisations and partners. The token is
-- shown once; only its SHA-256 hash is stored. Prefix "iqs_" + 4 characters is shown in lists. Never issued to
-- learners. Table design: docs/DATABASE.md §5.1 (acc_api_tokens) · docs/API.md §3 (adds name and created_at).

CREATE TABLE IF NOT EXISTS acc_api_tokens (
  id CHAR(36) NOT NULL PRIMARY KEY,
  owner_type VARCHAR(10) NOT NULL CHECK (owner_type IN ('user','org','partner')),
  owner_id CHAR(36) NOT NULL,
  name VARCHAR(60) NOT NULL,
  prefix CHAR(8) NOT NULL,
  token_hash BINARY(32) NOT NULL,
  scopes JSON NOT NULL,
  expires_at DATETIME(3) NOT NULL,
  last_used_at DATETIME(3) NULL,
  revoked_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_token_hash (token_hash),
  KEY ix_token_owner (owner_type, owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
