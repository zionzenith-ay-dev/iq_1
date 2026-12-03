-- IQSkool — 180: consent method guardian_account (a signed-in, email-verified guardian adds a child)
--
-- File:    database/migrations/180_alter_cns_consents_method_guardian_account.sql
-- Phase:   0 · Step 0.7b Child profiles and child login (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
-- Spec:    docs/safeguarding-and-child-safety.md · docs/auth-guide.md

ALTER TABLE cns_consents
  MODIFY method VARCHAR(24) NOT NULL;
ALTER TABLE cns_consents DROP CONSTRAINT chk_cns_consents_method;
ALTER TABLE cns_consents ADD CONSTRAINT chk_cns_consents_method CHECK (method IN ('card_check','otp_verified_phone','school_agent','id_check','guardian_email_link','guardian_account'));
