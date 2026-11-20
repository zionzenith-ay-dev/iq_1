-- IQSkool — DEMO household with two children on the Family bundle (local and staging only; never production)
--
-- File:    database/seeds/demo/household_two_children.sql
-- Step:    0.4 demo data · 0.9 billing (docs/a0_dev.md)
--
-- family@demo.iqskool.test (Bola Family, password IQSkool-Demo-2026) looks after Chidi (10, Junior Builders, PIN 4826)
-- and Zainab (14, Teen Innovators, pictures lion, moon, star, football). Both are covered by one Family bundle bought
-- for 6 months that ends in about 10 days — so the parent home, billing page, renewal reminders and the finance
-- "plans ending in 14 days" figure all have something to show. The invoice, payment and ledger balance like a real
-- checkout. Dates are relative to the seed run. Load with: php scripts/db-seed.php --demo

INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('a22dba31-dbc3-5046-aa7b-b0536b483b0d', 'family@demo.iqskool.test', 'Bola Family', 'NG', NULL, NULL, 'guardian', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('a22dba31-dbc3-5046-aa7b-b0536b483b0d', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO org_organizations (id, type, name) VALUES ('9c63e68b-fc80-52d5-ba2d-f41c47056a3a', 'household', 'Bola Family''s family')
  ON DUPLICATE KEY UPDATE name = VALUES(name);
INSERT IGNORE INTO org_memberships (org_id, user_id, role) VALUES ('9c63e68b-fc80-52d5-ba2d-f41c47056a3a', 'a22dba31-dbc3-5046-aa7b-b0536b483b0d', 'owner');

INSERT INTO prf_learner_profiles (id, org_id, user_id, pseudo_id, display_name, birth_year, birth_month, band) VALUES
  ('38e5d8c5-213a-51ea-b8a4-00cecac0eedf', '9c63e68b-fc80-52d5-ba2d-f41c47056a3a', NULL, 'b4755dea-007c-5cec-93a7-b92a105c19e0', 'Chidi', 2016, 3, 'junior'),
  ('462e557e-c463-5d79-ac35-3c085d984454', '9c63e68b-fc80-52d5-ba2d-f41c47056a3a', NULL, '3f0332ee-92c4-57c0-a0e1-8112037c807c', 'Zainab', 2012, 8, 'teen')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name);
INSERT IGNORE INTO prf_guardian_links (guardian_user_id, learner_id, relationship, is_primary) VALUES
  ('a22dba31-dbc3-5046-aa7b-b0536b483b0d', '38e5d8c5-213a-51ea-b8a4-00cecac0eedf', 'parent', 1),
  ('a22dba31-dbc3-5046-aa7b-b0536b483b0d', '462e557e-c463-5d79-ac35-3c085d984454', 'parent', 1);
-- Added by their parent, which records consent (guardian_account), as the add-child flow does.
INSERT IGNORE INTO cns_consents (id, org_id, learner_id, guardian_user_id, scope, policy_version_id, method, granted_at) VALUES
  ('e79b4653-af7f-5e74-bc36-b49195a085a5', '9c63e68b-fc80-52d5-ba2d-f41c47056a3a', '38e5d8c5-213a-51ea-b8a4-00cecac0eedf', 'a22dba31-dbc3-5046-aa7b-b0536b483b0d', 'account', 'e08b50d6-9e31-54c0-96ea-ac10ae1efff5', 'guardian_account', '2026-11-18 00:00:00'),
  ('41164ad4-fba3-5f0d-9410-1899c8a2ece4', '9c63e68b-fc80-52d5-ba2d-f41c47056a3a', '462e557e-c463-5d79-ac35-3c085d984454', 'a22dba31-dbc3-5046-aa7b-b0536b483b0d', 'account', 'e08b50d6-9e31-54c0-96ea-ac10ae1efff5', 'guardian_account', '2026-11-18 00:00:00');
INSERT IGNORE INTO cns_consent_events (id, consent_id, event, actor_user_id, created_at) VALUES
  ('e79b4653-af7f-5e74-bc36-b49195a085a6', 'e79b4653-af7f-5e74-bc36-b49195a085a5', 'granted', 'a22dba31-dbc3-5046-aa7b-b0536b483b0d', '2026-11-18 00:00:00'),
  ('41164ad4-fba3-5f0d-9410-1899c8a2ece5', '41164ad4-fba3-5f0d-9410-1899c8a2ece4', 'granted', 'a22dba31-dbc3-5046-aa7b-b0536b483b0d', '2026-11-18 00:00:00');
INSERT INTO acc_learner_logins (learner_id, org_id, method, secret_hash) VALUES
  ('38e5d8c5-213a-51ea-b8a4-00cecac0eedf', '9c63e68b-fc80-52d5-ba2d-f41c47056a3a', 'pin', '$argon2id$v=19$m=65536,t=4,p=1$dFovTFp5bUFabi9lNjZ5dg$U6RHBeBY6hnul6SH4UgtuXN9towJlA9DH9Z0rbo2D9c'),
  ('462e557e-c463-5d79-ac35-3c085d984454', '9c63e68b-fc80-52d5-ba2d-f41c47056a3a', 'picture', '$argon2id$v=19$m=65536,t=4,p=1$SjJuWUE0Yy9ocEFnRlpuTw$EJkNzoT6T+JhiF6pb1dGD2/wguOFN7zDMvSWGi6YH9E')
  ON DUPLICATE KEY UPDATE method = VALUES(method), secret_hash = VALUES(secret_hash), failed_attempts = 0, locked_until = NULL;

-- Family bundle, 6 months (₦40,500), paid 172 days ago: one header line with the price, one ₦0 line per child.
INSERT INTO bil_customers (org_id, billing_email, billing_name) VALUES ('9c63e68b-fc80-52d5-ba2d-f41c47056a3a', 'family@demo.iqskool.test', 'Bola Family') ON DUPLICATE KEY UPDATE billing_name = VALUES(billing_name);
INSERT INTO bil_invoices (id, org_id, buyer_user_id, number, status, currency, subtotal_minor, total_minor, checkout_ref, issued_at, paid_at) VALUES ('ad9a1b2b-95ea-584d-afe3-7ebba8c59245', '9c63e68b-fc80-52d5-ba2d-f41c47056a3a', 'a22dba31-dbc3-5046-aa7b-b0536b483b0d', 'IQS-DEMO-000002', 'paid', 'NGN', 4050000, 4050000, 'iqs_demo_family_bundle', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 172 DAY), DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 172 DAY))
  ON DUPLICATE KEY UPDATE status = 'paid', issued_at = VALUES(issued_at), paid_at = VALUES(paid_at);
INSERT INTO bil_invoice_lines (id, invoice_id, description, item_type, item_ref, learner_id, term_months, quantity, unit_amount_minor, amount_minor, price_id, fulfilled_at) VALUES
  ('68ca9511-e1e5-5d84-ab71-0fbbc1d056c2', 'ad9a1b2b-95ea-584d-afe3-7ebba8c59245', 'Family plan, 6 months', 'plan', 'bulk.family', NULL, 6, 1, 4050000, 4050000, '28b85da4-d116-55d1-8133-009e29efad76', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 172 DAY)),
  ('f5657e79-93eb-53a1-95c4-c4696da07ee1', 'ad9a1b2b-95ea-584d-afe3-7ebba8c59245', 'Covers Chidi', 'plan', 'bulk.family', '38e5d8c5-213a-51ea-b8a4-00cecac0eedf', 6, 1, 0, 0, '28b85da4-d116-55d1-8133-009e29efad76', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 172 DAY)),
  ('6cce141b-77ac-52e6-b879-0931ef75d7f6', 'ad9a1b2b-95ea-584d-afe3-7ebba8c59245', 'Covers Zainab', 'plan', 'bulk.family', '462e557e-c463-5d79-ac35-3c085d984454', 6, 1, 0, 0, '28b85da4-d116-55d1-8133-009e29efad76', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 172 DAY))
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), fulfilled_at = VALUES(fulfilled_at);
INSERT INTO bil_payments (id, org_id, invoice_id, provider, provider_ref, method, amount_minor, currency, status) VALUES ('6231d62c-dc8b-5a76-a0b7-6d420095eed2', '9c63e68b-fc80-52d5-ba2d-f41c47056a3a', 'ad9a1b2b-95ea-584d-afe3-7ebba8c59245', 'paystack', 'iqs_demo_family_bundle', 'bank_transfer', 4050000, 'NGN', 'succeeded')
  ON DUPLICATE KEY UPDATE status = 'succeeded';
INSERT IGNORE INTO bil_ledger_entries (id, txn_id, account, org_id, amount_minor, currency, source_type, source_id) VALUES
  ('3809bc5d-fbcc-5412-98b1-4dfcc52416ea', '46bf91ac-9e30-5cc0-af65-3139ae0ff512', 'cash:paystack', '9c63e68b-fc80-52d5-ba2d-f41c47056a3a', 4050000, 'NGN', 'invoice', 'ad9a1b2b-95ea-584d-afe3-7ebba8c59245'),
  ('71e0610b-b55c-5406-ab19-98e2d156b566', '46bf91ac-9e30-5cc0-af65-3139ae0ff512', 'revenue:sales', '9c63e68b-fc80-52d5-ba2d-f41c47056a3a', -4050000, 'NGN', 'invoice', 'ad9a1b2b-95ea-584d-afe3-7ebba8c59245');
INSERT INTO bil_entitlements (id, org_id, learner_id, feature, limits, source, invoice_id, starts_at, expires_at) VALUES
  ('79423ff6-597d-50d0-99ab-24c0bdd19d52', '9c63e68b-fc80-52d5-ba2d-f41c47056a3a', '38e5d8c5-213a-51ea-b8a4-00cecac0eedf', 'plan', '{"product": "bulk.family", "name": "Family", "tier": "pro", "modules": {"studymate": "full", "examprep": "full", "mindgames": "full", "olympiad": "monthly"}, "tutor_subjects": false, "monthly_revenue_minor": 337500}', 'purchase', 'ad9a1b2b-95ea-584d-afe3-7ebba8c59245', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 172 DAY), DATE_ADD(DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 172 DAY), INTERVAL 6 MONTH)),
  ('05226518-203a-582a-aafa-20a01897ebef', '9c63e68b-fc80-52d5-ba2d-f41c47056a3a', '462e557e-c463-5d79-ac35-3c085d984454', 'plan', '{"product": "bulk.family", "name": "Family", "tier": "pro", "modules": {"studymate": "full", "examprep": "full", "mindgames": "full", "olympiad": "monthly"}, "tutor_subjects": false, "monthly_revenue_minor": 337500}', 'purchase', 'ad9a1b2b-95ea-584d-afe3-7ebba8c59245', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 172 DAY), DATE_ADD(DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 172 DAY), INTERVAL 6 MONTH))
  ON DUPLICATE KEY UPDATE starts_at = VALUES(starts_at), expires_at = VALUES(expires_at);
INSERT INTO bil_subscriptions (id, org_id, status, provider, provider_ref, current_period_start, current_period_end, reminded_14_at, reminded_3_at) VALUES
  ('ba94f686-18c3-5cd1-8860-7d6966ecbf91', '9c63e68b-fc80-52d5-ba2d-f41c47056a3a', 'active', 'paystack', 'iqs_demo_family_bundle', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 172 DAY), DATE_ADD(DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 172 DAY), INTERVAL 6 MONTH), NULL, NULL),
  ('730a65ff-11dc-572a-80cd-216350bb034d', '9c63e68b-fc80-52d5-ba2d-f41c47056a3a', 'active', 'paystack', 'iqs_demo_family_bundle', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 172 DAY), DATE_ADD(DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 172 DAY), INTERVAL 6 MONTH), NULL, NULL)
  ON DUPLICATE KEY UPDATE status = 'active', current_period_start = VALUES(current_period_start), current_period_end = VALUES(current_period_end), cancel_at_period_end = 0, reminded_14_at = NULL, reminded_3_at = NULL;
INSERT IGNORE INTO bil_subscription_items (id, subscription_id, price_id, quantity, learner_id) VALUES
  ('a2c3aa2c-87c4-5a60-98d8-c112633f1f6d', 'ba94f686-18c3-5cd1-8860-7d6966ecbf91', '28b85da4-d116-55d1-8133-009e29efad76', 1, '38e5d8c5-213a-51ea-b8a4-00cecac0eedf'),
  ('a38a6993-5a47-5565-a15b-6b0096a31852', '730a65ff-11dc-572a-80cd-216350bb034d', '28b85da4-d116-55d1-8133-009e29efad76', 1, '462e557e-c463-5d79-ac35-3c085d984454');
