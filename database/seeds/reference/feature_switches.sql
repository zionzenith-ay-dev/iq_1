-- IQSkool — Default feature switches (modules switch on as each step ships)
--
-- File:    database/seeds/reference/feature_switches.sql
-- Step:    0.4 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Idempotent (upserts with fixed UUIDs) — safe to re-run.
-- Load with: php scripts/db-seed.php

INSERT INTO sys_feature_switches (code, description, enabled) VALUES ('site.resource_hub', 'Public Resource Hub catalogue', 1)
  ON DUPLICATE KEY UPDATE description = VALUES(description);
INSERT INTO sys_feature_switches (code, description, enabled) VALUES ('site.blog', 'Public blog', 1)
  ON DUPLICATE KEY UPDATE description = VALUES(description);
INSERT INTO sys_feature_switches (code, description, enabled) VALUES ('site.contact_form', 'Contact and demo forms', 1)
  ON DUPLICATE KEY UPDATE description = VALUES(description);
INSERT INTO sys_feature_switches (code, description, enabled) VALUES ('auth.registration', 'Sign-up and sign-in (step 0.7)', 1)
  ON DUPLICATE KEY UPDATE description = VALUES(description);
INSERT INTO sys_feature_switches (code, description, enabled) VALUES ('pay.paystack', 'Paystack checkout (step 0.9)', 0)
  ON DUPLICATE KEY UPDATE description = VALUES(description);
INSERT INTO sys_feature_switches (code, description, enabled) VALUES ('module.studymate', 'StudyMate (step 1.2)', 0)
  ON DUPLICATE KEY UPDATE description = VALUES(description);
INSERT INTO sys_feature_switches (code, description, enabled) VALUES ('module.techkids', 'TechKids (step 1.3)', 0)
  ON DUPLICATE KEY UPDATE description = VALUES(description);
INSERT INTO sys_feature_switches (code, description, enabled) VALUES ('module.examprep', 'ExamPrep (step 2.1)', 0)
  ON DUPLICATE KEY UPDATE description = VALUES(description);
INSERT INTO sys_feature_switches (code, description, enabled) VALUES ('module.mindgames', 'MindGames (step 2.2)', 0)
  ON DUPLICATE KEY UPDATE description = VALUES(description);
INSERT INTO sys_feature_switches (code, description, enabled) VALUES ('module.ednet', 'EdNet (step 2.4)', 0)
  ON DUPLICATE KEY UPDATE description = VALUES(description);
INSERT INTO sys_feature_switches (code, description, enabled) VALUES ('module.resource_library', 'Resource Hub library and reader (step 2.7)', 0)
  ON DUPLICATE KEY UPDATE description = VALUES(description);
INSERT INTO sys_feature_switches (code, description, enabled) VALUES ('module.olympiad', 'Olympiad (step 3.1)', 0)
  ON DUPLICATE KEY UPDATE description = VALUES(description);
INSERT INTO sys_feature_switches (code, description, enabled) VALUES ('ai.tutor', 'Self-hosted AI tutor (step 2.3)', 0)
  ON DUPLICATE KEY UPDATE description = VALUES(description);
INSERT INTO sys_feature_switches (code, description, enabled, depends_on) VALUES ('ai.hints', 'AI hints on practice (step 2.3)', 0, '["ai.tutor"]')
  ON DUPLICATE KEY UPDATE description = VALUES(description);
INSERT INTO sys_feature_switches (code, description, enabled, depends_on) VALUES ('ai.code_feedback', 'TechKids code feedback (step 2.3)', 0, '["ai.tutor"]')
  ON DUPLICATE KEY UPDATE description = VALUES(description);
INSERT INTO sys_feature_switches (code, description, enabled, depends_on) VALUES ('ai.essay_feedback', 'Essay feedback (step 2.3)', 0, '["ai.tutor"]')
  ON DUPLICATE KEY UPDATE description = VALUES(description);
INSERT INTO sys_feature_switches (code, description, enabled, depends_on) VALUES ('ai.ednet_drafts', 'EdNet drafts for educators (step 2.3)', 0, '["ai.tutor"]')
  ON DUPLICATE KEY UPDATE description = VALUES(description);
