-- IQSkool — DEMO Paystack families: two parents with one child each and no plan, ready to try a payment
--
-- File:    database/seeds/demo/paystack_demo_families.sql
-- Step:    0.9 (docs/a0_dev.md) · docs/local-setup.md §5b
--
-- Chioma Okafor (paydemo1@) with Ebuka (9) and Ibrahim Bello (paydemo2@) with Fatima (14) start on the Free plan, so the
-- demo sign-in page (/dev/login) can send each straight to a Pro checkout. With no Paystack key the local mock gateway
-- (/dev/paystack) completes it; with a Paystack TEST key it goes to Paystack's test checkout (test card in local-setup).
-- Password IQSkool-Demo-2026; the children sign in with PIN 4826. Names are made up. Never loaded in production.

INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('0512b9d2-0bdd-5ee9-a6a5-87c84a6c5724', 'paydemo1@demo.iqskool.com', 'Chioma Okafor', 'NG', NULL, NULL, 'guardian', 'active', '2026-12-02 00:00:00', '2026-12-02 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('0512b9d2-0bdd-5ee9-a6a5-87c84a6c5724', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-12-02 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO org_organizations (id, type, name) VALUES ('26a3b2af-e782-5b89-bc75-f6f03cdef771', 'household', 'Okafor family')
  ON DUPLICATE KEY UPDATE name = VALUES(name);
INSERT IGNORE INTO org_memberships (org_id, user_id, role) VALUES ('26a3b2af-e782-5b89-bc75-f6f03cdef771', '0512b9d2-0bdd-5ee9-a6a5-87c84a6c5724', 'owner');
INSERT INTO prf_learner_profiles (id, org_id, user_id, pseudo_id, display_name, birth_year, birth_month, band) VALUES ('a1717265-3f14-5eb0-9f25-17e6bfa837d9', '26a3b2af-e782-5b89-bc75-f6f03cdef771', NULL, 'b39eea8d-f5ea-57cc-9e1e-abb06601fa8b', 'Ebuka', 2017, 4, 'junior')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name);
INSERT IGNORE INTO prf_guardian_links (guardian_user_id, learner_id, relationship, is_primary) VALUES ('0512b9d2-0bdd-5ee9-a6a5-87c84a6c5724', 'a1717265-3f14-5eb0-9f25-17e6bfa837d9', 'parent', 1);
INSERT IGNORE INTO cns_consents (id, org_id, learner_id, guardian_user_id, scope, policy_version_id, method, granted_at) VALUES ('7530e48e-54e2-59c8-82fa-011e250c0ffd', '26a3b2af-e782-5b89-bc75-f6f03cdef771', 'a1717265-3f14-5eb0-9f25-17e6bfa837d9', '0512b9d2-0bdd-5ee9-a6a5-87c84a6c5724', 'account', '1955b671-fd2e-57e7-8b60-cf2d11b1ec81', 'guardian_account', '2026-12-02 00:00:00');
INSERT INTO acc_learner_logins (learner_id, org_id, method, secret_hash) VALUES ('a1717265-3f14-5eb0-9f25-17e6bfa837d9', '26a3b2af-e782-5b89-bc75-f6f03cdef771', 'pin', '$argon2id$v=19$m=65536,t=4,p=1$dFovTFp5bUFabi9lNjZ5dg$U6RHBeBY6hnul6SH4UgtuXN9towJlA9DH9Z0rbo2D9c')
  ON DUPLICATE KEY UPDATE method = VALUES(method), secret_hash = VALUES(secret_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('70e07fa2-0569-5c5c-bcc1-8dc6d6a61149', 'paydemo2@demo.iqskool.com', 'Ibrahim Bello', 'NG', NULL, NULL, 'guardian', 'active', '2026-12-02 00:00:00', '2026-12-02 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('70e07fa2-0569-5c5c-bcc1-8dc6d6a61149', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-12-02 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO org_organizations (id, type, name) VALUES ('813bcab6-b84b-5ec6-919a-8b96344bab71', 'household', 'Bello family')
  ON DUPLICATE KEY UPDATE name = VALUES(name);
INSERT IGNORE INTO org_memberships (org_id, user_id, role) VALUES ('813bcab6-b84b-5ec6-919a-8b96344bab71', '70e07fa2-0569-5c5c-bcc1-8dc6d6a61149', 'owner');
INSERT INTO prf_learner_profiles (id, org_id, user_id, pseudo_id, display_name, birth_year, birth_month, band) VALUES ('53401a5a-7729-5f5f-b365-33ab4c8c6d08', '813bcab6-b84b-5ec6-919a-8b96344bab71', NULL, '11af299d-fd78-5470-aea3-3742d6be8722', 'Fatima', 2012, 9, 'teen')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name);
INSERT IGNORE INTO prf_guardian_links (guardian_user_id, learner_id, relationship, is_primary) VALUES ('70e07fa2-0569-5c5c-bcc1-8dc6d6a61149', '53401a5a-7729-5f5f-b365-33ab4c8c6d08', 'parent', 1);
INSERT IGNORE INTO cns_consents (id, org_id, learner_id, guardian_user_id, scope, policy_version_id, method, granted_at) VALUES ('12a12c52-0f30-5c65-90bc-c9c617438f1a', '813bcab6-b84b-5ec6-919a-8b96344bab71', '53401a5a-7729-5f5f-b365-33ab4c8c6d08', '70e07fa2-0569-5c5c-bcc1-8dc6d6a61149', 'account', '1955b671-fd2e-57e7-8b60-cf2d11b1ec81', 'guardian_account', '2026-12-02 00:00:00');
INSERT INTO acc_learner_logins (learner_id, org_id, method, secret_hash) VALUES ('53401a5a-7729-5f5f-b365-33ab4c8c6d08', '813bcab6-b84b-5ec6-919a-8b96344bab71', 'pin', '$argon2id$v=19$m=65536,t=4,p=1$dFovTFp5bUFabi9lNjZ5dg$U6RHBeBY6hnul6SH4UgtuXN9towJlA9DH9Z0rbo2D9c')
  ON DUPLICATE KEY UPDATE method = VALUES(method), secret_hash = VALUES(secret_hash), failed_attempts = 0, locked_until = NULL;
