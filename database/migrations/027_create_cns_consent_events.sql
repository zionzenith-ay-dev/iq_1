-- IQSkool — Create table cns_consent_events
--
-- File:    database/migrations/027_create_cns_consent_events.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for cns_consent_events).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS cns_consent_events (
  id CHAR(36) PRIMARY KEY,
  consent_id CHAR(36) NOT NULL,
  event VARCHAR(10) NOT NULL CHECK (event IN ('granted','revoked','renewed')),
  actor_user_id CHAR(36) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_ce_consent (consent_id),
  CONSTRAINT fk_ce_consent FOREIGN KEY (consent_id) REFERENCES cns_consents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
