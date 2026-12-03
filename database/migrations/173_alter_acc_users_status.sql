-- IQSkool — Account statuses for email verification and guardian consent; TOTP flag
--
-- File:    database/migrations/173_alter_acc_users_status.sql
-- Phase:   0 · Step 0.7 Authentication and consent (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
-- Spec:    docs/auth-guide.md · docs/roles.md

ALTER TABLE acc_users
  MODIFY status VARCHAR(24) NOT NULL DEFAULT 'pending_verification',
  ADD COLUMN birth_year SMALLINT NULL AFTER country,
  ADD COLUMN birth_month TINYINT NULL AFTER birth_year,
  ADD COLUMN terms_accepted_at DATETIME(3) NULL AFTER phone_verified_at;
ALTER TABLE acc_users DROP CONSTRAINT chk_acc_users_status;
ALTER TABLE acc_users ADD CONSTRAINT chk_acc_users_status CHECK (status IN ('pending_verification','pending_consent','active','locked','deleted'));
