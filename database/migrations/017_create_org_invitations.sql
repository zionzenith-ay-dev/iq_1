-- IQSkool — Create table org_invitations
--
-- File:    database/migrations/017_create_org_invitations.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for org_invitations).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS org_invitations (
  id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  email VARCHAR(254) NULL,
  phone_hash BINARY(32) NULL,
  role VARCHAR(16) NOT NULL,
  token_hash BINARY(32) NOT NULL,
  invited_by CHAR(36) NOT NULL,
  expires_at DATETIME(3) NOT NULL,
  accepted_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_invite_token (token_hash),
  CONSTRAINT fk_inv_org FOREIGN KEY (org_id) REFERENCES org_organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
