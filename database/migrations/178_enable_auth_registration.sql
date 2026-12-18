-- IQSkool — 178: switch on sign-up and sign-in (step 0.7 shipped)
-- Seeds never change a switch's enabled flag (admins own that), so databases seeded before step 0.7 need this
-- one-off data change. New databases get the same value from database/seeds/reference/feature_switches.sql.
-- Spec: docs/auth-guide.md §10 · docs/a0_dev.md step 0.7
INSERT INTO sys_feature_switches (code, description, enabled) VALUES ('auth.registration', 'Sign-up and sign-in (step 0.7)', 1)
  ON DUPLICATE KEY UPDATE enabled = 1;
