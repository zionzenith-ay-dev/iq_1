-- IQSkool — Social sign-in providers: Google, Facebook, LinkedIn (+ devmock for local testing only)
--
-- File:    database/migrations/174_alter_acc_oauth_identities_provider.sql
-- Phase:   0 · Step 0.7 Authentication and consent (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
-- Spec:    docs/auth-guide.md · docs/roles.md

ALTER TABLE acc_oauth_identities
  MODIFY provider VARCHAR(20) NOT NULL,
  ADD COLUMN email VARCHAR(254) NULL AFTER provider_subject,
  ADD COLUMN last_login_at DATETIME(3) NULL AFTER email;
ALTER TABLE acc_oauth_identities DROP CONSTRAINT chk_acc_oauth_identities_provider;
ALTER TABLE acc_oauth_identities ADD CONSTRAINT chk_acc_oauth_identities_provider CHECK (provider IN ('google','facebook','linkedin','apple','microsoft','school_sso','devmock'));
