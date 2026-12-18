-- IQSkool — Create table en_credentials
--
-- File:    database/migrations/127_create_en_credentials.sql
-- Phase:   2 · Step 2.4 EdNet v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for en_credentials).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS en_credentials (
  id CHAR(36) PRIMARY KEY,
  definition_id CHAR(36) NOT NULL,
  educator_id CHAR(36) NOT NULL,
  issued_at DATETIME(3) NOT NULL,
  expires_at DATETIME(3) NULL,
  verification_code VARCHAR(20) NOT NULL,
  signed_payload JSON NOT NULL,
  revoked_at DATETIME(3) NULL,
  revocation_reason VARCHAR(255) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_cred_code (verification_code),
  UNIQUE KEY uq_cred_holder (definition_id, educator_id),
  CONSTRAINT fk_cr_def FOREIGN KEY (definition_id) REFERENCES en_credential_definitions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
