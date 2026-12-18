-- IQSkool — Guardian consent by verified guardian email link (learners 13–17 who self-register)
--
-- File:    database/migrations/175_alter_cns_consents_method.sql
-- Phase:   0 · Step 0.7 Authentication and consent (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
-- Spec:    docs/auth-guide.md · docs/roles.md

ALTER TABLE cns_consents
  MODIFY method VARCHAR(24) NOT NULL;
ALTER TABLE cns_consents DROP CONSTRAINT chk_cns_consents_method;
ALTER TABLE cns_consents ADD CONSTRAINT chk_cns_consents_method CHECK (method IN ('card_check','otp_verified_phone','school_agent','id_check','guardian_email_link'));
