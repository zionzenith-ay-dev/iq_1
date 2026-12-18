-- IQSkool — Link a learner profile to its own login (learners 13–18 with email accounts)
--
-- File:    database/migrations/176_alter_prf_learner_profiles_user.sql
-- Phase:   0 · Step 0.7 Authentication and consent (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
-- Spec:    docs/auth-guide.md · docs/roles.md

ALTER TABLE prf_learner_profiles
  ADD COLUMN user_id CHAR(36) NULL AFTER org_id,
  ADD UNIQUE KEY uq_learner_user (user_id);
