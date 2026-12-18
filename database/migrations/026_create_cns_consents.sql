-- IQSkool — Create table cns_consents
--
-- File:    database/migrations/026_create_cns_consents.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for cns_consents).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS cns_consents (
  id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  guardian_user_id CHAR(36) NOT NULL,
  scope VARCHAR(60) NOT NULL,
  policy_version_id CHAR(36) NOT NULL,
  method VARCHAR(20) NOT NULL,
  CONSTRAINT chk_cns_consents_method CHECK (method IN ('card_check','otp_verified_phone','school_agent','id_check')),
  granted_at DATETIME(3) NOT NULL,
  revoked_at DATETIME(3) NULL,
  evidence_ref VARCHAR(120) NULL,
  active_flag TINYINT AS (IF(revoked_at IS NULL, 1, NULL)) VIRTUAL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_consent_active (learner_id, scope, active_flag),
  CONSTRAINT fk_cns_policy FOREIGN KEY (policy_version_id) REFERENCES cns_policy_versions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
