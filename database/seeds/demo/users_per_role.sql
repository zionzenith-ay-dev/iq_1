-- IQSkool — DEMO users, one per dashboard role (local and staging only; never production)
--
-- File:    database/seeds/demo/users_per_role.sql
-- Step:    0.7 / 0.8 (docs/a0_dev.md)
-- Password for every demo account: IQSkool-Demo-2026   (Argon2id hash below)
-- Staff accounts (admin, gamemgr, exammgr, safeguarding, support, finance) must pass two-step verification:
--   php scripts/dev/totp.php admin@demo.iqskool.com   prints a setup key and the current 6-digit code.
-- The learner (born May 2012) is linked to parent@demo with guardian consent; teacher@demo is also a parent
-- (shows the role switcher). Child sign-in (step 0.7b): Kemi (8, teacher@demo's child) uses PIN 4826; Ada (6, parent@demo's
-- child) uses the pictures lion, moon, star, football. A parent must first trust the device at /parent/devices.
-- Load with: php scripts/db-seed.php --demo

INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('c4c60b45-927c-5988-a767-64dea3eaa78e', 'learner@demo.iqskool.com', 'Tolu Learner', 'NG', 2012, 5, 'learner', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('c4c60b45-927c-5988-a767-64dea3eaa78e', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('437c8f49-c842-52a4-99f5-164e492c5b74', 'parent@demo.iqskool.com', 'Ngozi Parent', 'NG', NULL, NULL, 'guardian', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('437c8f49-c842-52a4-99f5-164e492c5b74', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('e2d8dde3-a2ed-57a7-94f3-9147679df535', 'teacher@demo.iqskool.com', 'Emeka Teacher', 'NG', NULL, NULL, 'teacher', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('e2d8dde3-a2ed-57a7-94f3-9147679df535', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
-- The IQSkool lead tutor (demo): teacher of every IQSkool Academy class (database/seeds/reference/academy_classes.sql).
INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('57a7cf17-2ffc-5188-8d35-d6325bcbe5e9', 'leadtutor@demo.iqskool.com', 'Funmi Lead Tutor', 'NG', NULL, NULL, 'teacher', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('57a7cf17-2ffc-5188-8d35-d6325bcbe5e9', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('1533af1b-75e5-5c26-ab50-3e02e777aaf3', 'tutor@demo.iqskool.com', 'Amina Tutor', 'NG', NULL, NULL, 'tutor', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('1533af1b-75e5-5c26-ab50-3e02e777aaf3', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('18dcd5d7-38c1-59fc-97f6-9cdced21f1c2', 'school@demo.iqskool.com', 'Bola School Admin', 'NG', NULL, NULL, 'school_admin', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('18dcd5d7-38c1-59fc-97f6-9cdced21f1c2', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('e7293a65-e3c6-5a7d-a911-558e72470f53', 'club@demo.iqskool.com', 'Kunle Club Lead', 'NG', NULL, NULL, 'school_admin', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('e7293a65-e3c6-5a7d-a911-558e72470f53', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('f01a769e-65ad-56b0-883e-62d3b2b8fbc8', 'judge@demo.iqskool.com', 'Dr Ife Judge', 'NG', NULL, NULL, 'judge', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('f01a769e-65ad-56b0-883e-62d3b2b8fbc8', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('9585e822-1e54-5d3d-a51b-67c9c8b96a80', 'sponsor@demo.iqskool.com', 'Demo Sponsor Ltd', 'NG', NULL, NULL, 'sponsor', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('9585e822-1e54-5d3d-a51b-67c9c8b96a80', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('b501d248-0285-5e7d-8227-bb3bba0cd064', 'author@demo.iqskool.com', 'Chidi Author', 'NG', NULL, NULL, 'creator', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('b501d248-0285-5e7d-8227-bb3bba0cd064', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
-- A second author, so studio work can be reviewed by someone other than its writer (two-person rule).
INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('ade7a191-a3be-569a-8557-e3369f7ef9b7', 'editor@demo.iqskool.com', 'Funmi Editor', 'NG', NULL, NULL, 'creator', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('ade7a191-a3be-569a-8557-e3369f7ef9b7', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('4186c326-04e9-5dd9-a0a2-d18feb627554', 'admin@demo.iqskool.com', 'Ada Admin', 'NG', NULL, NULL, 'staff', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('4186c326-04e9-5dd9-a0a2-d18feb627554', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('817ff394-1118-5033-855c-4235f780bdf3', 'gamemgr@demo.iqskool.com', 'Seun Game Manager', 'NG', NULL, NULL, 'staff', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('817ff394-1118-5033-855c-4235f780bdf3', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('fce7aceb-5233-51b6-b2f2-41acd1c1202f', 'exammgr@demo.iqskool.com', 'Funmi Exam Manager', 'NG', NULL, NULL, 'staff', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('fce7aceb-5233-51b6-b2f2-41acd1c1202f', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('1789310a-c578-5e26-83d9-110629a697c1', 'safeguarding@demo.iqskool.com', 'Grace Safeguarding Lead', 'NG', NULL, NULL, 'staff', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('1789310a-c578-5e26-83d9-110629a697c1', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('9eff96be-b7f4-5cd8-a3ff-0b311ce09dc6', 'support@demo.iqskool.com', 'Yemi Support', 'NG', NULL, NULL, 'staff', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('9eff96be-b7f4-5cd8-a3ff-0b311ce09dc6', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('225a50b0-19bd-5f36-a13b-3e31bedee1d4', 'finance@demo.iqskool.com', 'Tunde Finance', 'NG', NULL, NULL, 'staff', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('225a50b0-19bd-5f36-a13b-3e31bedee1d4', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;

INSERT IGNORE INTO acc_staff_roles (user_id, role) VALUES ('4186c326-04e9-5dd9-a0a2-d18feb627554', 'admin');
INSERT IGNORE INTO acc_staff_roles (user_id, role) VALUES ('817ff394-1118-5033-855c-4235f780bdf3', 'game_manager');
INSERT IGNORE INTO acc_staff_roles (user_id, role) VALUES ('fce7aceb-5233-51b6-b2f2-41acd1c1202f', 'exam_manager');
INSERT IGNORE INTO acc_staff_roles (user_id, role) VALUES ('1789310a-c578-5e26-83d9-110629a697c1', 'safeguarding');
INSERT IGNORE INTO acc_staff_roles (user_id, role) VALUES ('9eff96be-b7f4-5cd8-a3ff-0b311ce09dc6', 'support');
INSERT IGNORE INTO acc_staff_roles (user_id, role) VALUES ('225a50b0-19bd-5f36-a13b-3e31bedee1d4', 'finance');

INSERT INTO org_organizations (id, type, name) VALUES ('d6d47202-a3ea-5505-a4b7-2cfa6fe3607d', 'household', 'Ngozi Parent''s family')
  ON DUPLICATE KEY UPDATE name = VALUES(name);
INSERT IGNORE INTO org_memberships (org_id, user_id, role) VALUES ('d6d47202-a3ea-5505-a4b7-2cfa6fe3607d', '437c8f49-c842-52a4-99f5-164e492c5b74', 'owner');
INSERT INTO org_organizations (id, type, name) VALUES ('803bef41-476d-5c35-b8b9-b52d3fc948ff', 'household', 'Emeka Teacher''s family')
  ON DUPLICATE KEY UPDATE name = VALUES(name);
INSERT IGNORE INTO org_memberships (org_id, user_id, role) VALUES ('803bef41-476d-5c35-b8b9-b52d3fc948ff', 'e2d8dde3-a2ed-57a7-94f3-9147679df535', 'owner');
INSERT INTO org_organizations (id, type, name) VALUES ('1509d220-057b-58b0-b937-13b1441a0bef', 'tutor_org', 'Emeka Teacher')
  ON DUPLICATE KEY UPDATE name = VALUES(name);
INSERT IGNORE INTO org_memberships (org_id, user_id, role) VALUES ('1509d220-057b-58b0-b937-13b1441a0bef', 'e2d8dde3-a2ed-57a7-94f3-9147679df535', 'teacher');
INSERT INTO org_organizations (id, type, name) VALUES ('fffd6ada-c418-5647-9fba-c3249b1af6e0', 'tutor_org', 'Amina Tutor')
  ON DUPLICATE KEY UPDATE name = VALUES(name);
INSERT IGNORE INTO org_memberships (org_id, user_id, role) VALUES ('fffd6ada-c418-5647-9fba-c3249b1af6e0', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', 'tutor');
INSERT INTO org_organizations (id, type, name) VALUES ('9018cd13-4567-5ccd-aefe-ab505e34eea2', 'school', 'Demo Academy, Lagos')
  ON DUPLICATE KEY UPDATE name = VALUES(name);
INSERT IGNORE INTO org_memberships (org_id, user_id, role) VALUES ('9018cd13-4567-5ccd-aefe-ab505e34eea2', '18dcd5d7-38c1-59fc-97f6-9cdced21f1c2', 'school_admin');
INSERT IGNORE INTO org_memberships (org_id, user_id, role) VALUES ('9018cd13-4567-5ccd-aefe-ab505e34eea2', 'e2d8dde3-a2ed-57a7-94f3-9147679df535', 'teacher');
INSERT INTO org_organizations (id, type, name) VALUES ('40d792be-619a-5e6a-a5d6-8daec5198ca5', 'club', 'Demo Coding & Chess Club')
  ON DUPLICATE KEY UPDATE name = VALUES(name);
INSERT IGNORE INTO org_memberships (org_id, user_id, role) VALUES ('40d792be-619a-5e6a-a5d6-8daec5198ca5', 'e7293a65-e3c6-5a7d-a911-558e72470f53', 'school_admin');

INSERT INTO prf_learner_profiles (id, org_id, user_id, pseudo_id, display_name, birth_year, birth_month, band) VALUES ('2461c84f-ba83-566a-882b-0a9db2d7a100', 'd6d47202-a3ea-5505-a4b7-2cfa6fe3607d', 'c4c60b45-927c-5988-a767-64dea3eaa78e', '4bd3a877-75d9-5707-84ab-b8f974c99054', 'Tolu', 2012, 5, 'teen')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name);
INSERT INTO prf_learner_profiles (id, org_id, user_id, pseudo_id, display_name, birth_year, birth_month, band) VALUES ('6addea38-579d-5659-9cc8-f215565eab70', '803bef41-476d-5c35-b8b9-b52d3fc948ff', NULL, '7f0ef130-6182-54af-95db-b87539857dcf', 'Kemi', 2017, 9, 'junior')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name);
INSERT IGNORE INTO prf_guardian_links (guardian_user_id, learner_id, relationship, is_primary) VALUES ('437c8f49-c842-52a4-99f5-164e492c5b74', '2461c84f-ba83-566a-882b-0a9db2d7a100', 'parent', 1);
INSERT IGNORE INTO prf_guardian_links (guardian_user_id, learner_id, relationship, is_primary) VALUES ('e2d8dde3-a2ed-57a7-94f3-9147679df535', '6addea38-579d-5659-9cc8-f215565eab70', 'parent', 1);
INSERT INTO cns_consents (id, org_id, learner_id, guardian_user_id, scope, policy_version_id, method, granted_at) VALUES ('5d13d5ee-3665-56a0-a45d-491e24be613b', 'd6d47202-a3ea-5505-a4b7-2cfa6fe3607d', '2461c84f-ba83-566a-882b-0a9db2d7a100', '437c8f49-c842-52a4-99f5-164e492c5b74', 'account', '1955b671-fd2e-57e7-8b60-cf2d11b1ec81', 'guardian_email_link', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE granted_at = VALUES(granted_at);
-- Ada and Kemi were added by their parent, which records consent (guardian_account), as the add-child flow does.
INSERT IGNORE INTO cns_consents (id, org_id, learner_id, guardian_user_id, scope, policy_version_id, method, granted_at) VALUES ('7b3c1f0e-5a2d-5e8b-9c41-2f6a8d0e1a01', 'd6d47202-a3ea-5505-a4b7-2cfa6fe3607d', 'a76c91a4-d21e-50cb-86f7-7015496d4949', '437c8f49-c842-52a4-99f5-164e492c5b74', 'account', '1955b671-fd2e-57e7-8b60-cf2d11b1ec81', 'guardian_account', '2026-11-18 00:00:00'), ('7b3c1f0e-5a2d-5e8b-9c41-2f6a8d0e1a02', '803bef41-476d-5c35-b8b9-b52d3fc948ff', '6addea38-579d-5659-9cc8-f215565eab70', 'e2d8dde3-a2ed-57a7-94f3-9147679df535', 'account', '1955b671-fd2e-57e7-8b60-cf2d11b1ec81', 'guardian_account', '2026-11-18 00:00:00');

INSERT INTO prf_learner_profiles (id, org_id, user_id, pseudo_id, display_name, birth_year, birth_month, band) VALUES ('a76c91a4-d21e-50cb-86f7-7015496d4949', 'd6d47202-a3ea-5505-a4b7-2cfa6fe3607d', NULL, '4ff66d20-8468-5a28-8497-71b7eb97535c', 'Ada', 2020, 2, 'little')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name);
INSERT IGNORE INTO prf_guardian_links (guardian_user_id, learner_id, relationship, is_primary) VALUES ('437c8f49-c842-52a4-99f5-164e492c5b74', 'a76c91a4-d21e-50cb-86f7-7015496d4949', 'parent', 1);
INSERT INTO acc_learner_logins (learner_id, org_id, method, secret_hash) VALUES ('6addea38-579d-5659-9cc8-f215565eab70', '803bef41-476d-5c35-b8b9-b52d3fc948ff', 'pin', '$argon2id$v=19$m=65536,t=4,p=1$dFovTFp5bUFabi9lNjZ5dg$U6RHBeBY6hnul6SH4UgtuXN9towJlA9DH9Z0rbo2D9c')
  ON DUPLICATE KEY UPDATE method = VALUES(method), secret_hash = VALUES(secret_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO acc_learner_logins (learner_id, org_id, method, secret_hash) VALUES ('a76c91a4-d21e-50cb-86f7-7015496d4949', 'd6d47202-a3ea-5505-a4b7-2cfa6fe3607d', 'picture', '$argon2id$v=19$m=65536,t=4,p=1$SjJuWUE0Yy9ocEFnRlpuTw$EJkNzoT6T+JhiF6pb1dGD2/wguOFN7zDMvSWGi6YH9E')
  ON DUPLICATE KEY UPDATE method = VALUES(method), secret_hash = VALUES(secret_hash), failed_attempts = 0, locked_until = NULL;
