-- IQSkool — Products and NGN price book (client decision 2026-11-18)
--
-- File:    database/seeds/reference/price_book.sql
-- Step:    0.9 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Idempotent (upserts with fixed UUIDs) — safe to re-run.
-- Load with: php scripts/db-seed.php

-- Individual: Pro ₦4,500 · Elite ₦6,500 · Genius ₦9,000 per learner/month. Bulk: Family (2) ₦7,500 · Family Plus (3–5) ₦12,500 · Teacher Pro ₦5,000 per month · School ₦3,500 per learner/year.
-- 6 months = 6 × monthly − 10%; 12 months = 12 × monthly − 20%. Amounts in kobo.

INSERT INTO cat_products (id, code, kind, tier, name, min_learners, max_learners, features, sort_order, active) VALUES ('0d1874bb-9eff-54ec-90fd-e31202ea9bf4', 'plan.free', 'plan', 'free', 'Free', NULL, NULL, '{"studymate.subjects": 1, "examprep.mocks_per_month": 2, "ai.hints_per_day": 10}', 10, 1)
  ON DUPLICATE KEY UPDATE kind = VALUES(kind), tier = VALUES(tier), name = VALUES(name), min_learners = VALUES(min_learners), max_learners = VALUES(max_learners), features = VALUES(features), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cat_products (id, code, kind, tier, name, min_learners, max_learners, features, sort_order, active) VALUES ('28bc025f-5156-594c-a415-731061b58b49', 'plan.pro', 'plan', 'pro', 'Pro', NULL, NULL, '{"studymate.subjects": "all", "techkids.tier": "pro", "examprep.mocks_per_month": null, "ai.hints_per_day": 100}', 20, 1)
  ON DUPLICATE KEY UPDATE kind = VALUES(kind), tier = VALUES(tier), name = VALUES(name), min_learners = VALUES(min_learners), max_learners = VALUES(max_learners), features = VALUES(features), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cat_products (id, code, kind, tier, name, min_learners, max_learners, features, sort_order, active) VALUES ('678fcb39-04f5-5daf-9058-154fce3d5835', 'plan.elite', 'plan', 'elite', 'Elite', NULL, NULL, '{"studymate.subjects": "all", "techkids.tier": "elite", "examprep.mocks_per_month": null, "ai.hints_per_day": 200}', 30, 1)
  ON DUPLICATE KEY UPDATE kind = VALUES(kind), tier = VALUES(tier), name = VALUES(name), min_learners = VALUES(min_learners), max_learners = VALUES(max_learners), features = VALUES(features), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cat_products (id, code, kind, tier, name, min_learners, max_learners, features, sort_order, active) VALUES ('79a68bed-5044-556c-93dc-331e8e8bc3d2', 'plan.genius', 'plan', 'genius', 'Genius', NULL, NULL, '{"studymate.subjects": "all", "techkids.tier": "genius", "examprep.mocks_per_month": null, "ai.hints_per_day": 500, "price_lock_months": 12}', 40, 1)
  ON DUPLICATE KEY UPDATE kind = VALUES(kind), tier = VALUES(tier), name = VALUES(name), min_learners = VALUES(min_learners), max_learners = VALUES(max_learners), features = VALUES(features), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cat_products (id, code, kind, tier, name, min_learners, max_learners, features, sort_order, active) VALUES ('8e80d6e6-3acf-57f2-bd86-529ab58c5207', 'bulk.family', 'bulk_plan', 'pro', 'Family', 2, 2, '{"children": 2, "learner_tier": "pro", "parent_reports": true}', 50, 1)
  ON DUPLICATE KEY UPDATE kind = VALUES(kind), tier = VALUES(tier), name = VALUES(name), min_learners = VALUES(min_learners), max_learners = VALUES(max_learners), features = VALUES(features), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cat_products (id, code, kind, tier, name, min_learners, max_learners, features, sort_order, active) VALUES ('334c1462-58e6-520d-bc15-d4da9fee04ef', 'bulk.family_plus', 'bulk_plan', 'pro', 'Family Plus', 3, 5, '{"children_min": 3, "children_max": 5, "learner_tier": "pro", "live_clubs": true, "tutor_review_credits": 2}', 60, 1)
  ON DUPLICATE KEY UPDATE kind = VALUES(kind), tier = VALUES(tier), name = VALUES(name), min_learners = VALUES(min_learners), max_learners = VALUES(max_learners), features = VALUES(features), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cat_products (id, code, kind, tier, name, min_learners, max_learners, features, sort_order, active) VALUES ('9dd2cbf6-38ab-5d60-b63e-1f3b233ded51', 'bulk.teacher_pro', 'bulk_plan', NULL, 'Teacher Pro', NULL, NULL, '{"ednet": "pro", "ai.drafts_per_day": 100}', 70, 1)
  ON DUPLICATE KEY UPDATE kind = VALUES(kind), tier = VALUES(tier), name = VALUES(name), min_learners = VALUES(min_learners), max_learners = VALUES(max_learners), features = VALUES(features), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cat_products (id, code, kind, tier, name, min_learners, max_learners, features, sort_order, active) VALUES ('15e8597c-0ca2-5c94-9a24-d869ae7dfd64', 'seat.school', 'seat_license', NULL, 'School', NULL, NULL, '{"learner_tier": "pro", "ednet_for_teachers": true, "school_dashboard": true}', 80, 1)
  ON DUPLICATE KEY UPDATE kind = VALUES(kind), tier = VALUES(tier), name = VALUES(name), min_learners = VALUES(min_learners), max_learners = VALUES(max_learners), features = VALUES(features), sort_order = VALUES(sort_order), active = VALUES(active);

INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('fbeae92e-54b0-5768-8cac-f3cdf6c1a58f', '0d1874bb-9eff-54ec-90fd-e31202ea9bf4', 'NG', 'NGN', 0, 'month', 1, 'learner', 0, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('d8aabfb1-4142-59cc-9ef3-3478237f91bf', '28bc025f-5156-594c-a415-731061b58b49', 'NG', 'NGN', 450000, 'month', 1, 'learner', 0, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('7aed8850-45de-5b1f-a425-664d4c9c2397', '28bc025f-5156-594c-a415-731061b58b49', 'NG', 'NGN', 2430000, 'month', 6, 'learner', 1000, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('c09f899e-af63-5409-9ed4-367a48cba9ed', '28bc025f-5156-594c-a415-731061b58b49', 'NG', 'NGN', 4320000, 'month', 12, 'learner', 2000, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('1a8494c8-7a52-52dc-95ef-b8c76a3e3fa8', '678fcb39-04f5-5daf-9058-154fce3d5835', 'NG', 'NGN', 650000, 'month', 1, 'learner', 0, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('72b7d4db-278e-5ffc-af54-26c500be35a9', '678fcb39-04f5-5daf-9058-154fce3d5835', 'NG', 'NGN', 3510000, 'month', 6, 'learner', 1000, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('a2f40d9d-8940-5036-98a4-7ac5dc323e41', '678fcb39-04f5-5daf-9058-154fce3d5835', 'NG', 'NGN', 6240000, 'month', 12, 'learner', 2000, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('3b725b50-41f5-511e-838d-9b847e1f32da', '79a68bed-5044-556c-93dc-331e8e8bc3d2', 'NG', 'NGN', 900000, 'month', 1, 'learner', 0, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('5766b06d-16ce-5d19-957f-70c6c56d047c', '79a68bed-5044-556c-93dc-331e8e8bc3d2', 'NG', 'NGN', 4860000, 'month', 6, 'learner', 1000, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('50a1d856-c432-5c8a-b598-0b6706985656', '79a68bed-5044-556c-93dc-331e8e8bc3d2', 'NG', 'NGN', 8640000, 'month', 12, 'learner', 2000, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('3900fc06-8e69-5cf2-bf29-bae84d0b9711', '8e80d6e6-3acf-57f2-bd86-529ab58c5207', 'NG', 'NGN', 750000, 'month', 1, 'account', 0, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('28b85da4-d116-55d1-8133-009e29efad76', '8e80d6e6-3acf-57f2-bd86-529ab58c5207', 'NG', 'NGN', 4050000, 'month', 6, 'account', 1000, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('4d3007f2-4c11-54e6-b1d5-340f954b6887', '8e80d6e6-3acf-57f2-bd86-529ab58c5207', 'NG', 'NGN', 7200000, 'month', 12, 'account', 2000, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('53972e9a-a85e-5b52-86ae-585d55139f97', '334c1462-58e6-520d-bc15-d4da9fee04ef', 'NG', 'NGN', 1250000, 'month', 1, 'account', 0, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('dff517c9-7a31-5e57-a71c-2871eccd38d4', '334c1462-58e6-520d-bc15-d4da9fee04ef', 'NG', 'NGN', 6750000, 'month', 6, 'account', 1000, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('bcc2a84e-7735-5a65-b6e4-4cf695b59c4b', '334c1462-58e6-520d-bc15-d4da9fee04ef', 'NG', 'NGN', 12000000, 'month', 12, 'account', 2000, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('29fd2f3d-fdb5-5e73-9eee-a1e212dd8cc4', '9dd2cbf6-38ab-5d60-b63e-1f3b233ded51', 'NG', 'NGN', 500000, 'month', 1, 'educator', 0, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('4193acdd-c37b-5907-b828-f1d83193baee', '9dd2cbf6-38ab-5d60-b63e-1f3b233ded51', 'NG', 'NGN', 2700000, 'month', 6, 'educator', 1000, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('0a22a9e7-9f2a-5643-a1d3-13ba5ff7210b', '9dd2cbf6-38ab-5d60-b63e-1f3b233ded51', 'NG', 'NGN', 4800000, 'month', 12, 'educator', 2000, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('9d11fe89-1296-530e-9d1a-b536bd9b2504', '15e8597c-0ca2-5c94-9a24-d869ae7dfd64', 'NG', 'NGN', 350000, 'year', 1, 'learner', 0, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);

-- ---------------------------------------------------------------------------------------------------------------
-- Step 0.9 additions (2026-11-18): every purchase is for a fixed term of 3, 6 or 12 months.
-- 3 months = 3 × monthly price (no discount); 6 months −10%; 12 months −20% (rows above). Monthly rows stay as the
-- list price shown on the pricing page but are not sold at checkout. Module access per plan is in features.modules:
-- full | limited (Free) | olympiad: daily | monthly | qualifier | all. Applied with JSON_MERGE_PATCH so the rows above stay as written.
-- Generator note: scripts/dev/generators/gen_seeds.py does not know these rows; edit this file directly from now on.

INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('a647bdc9-6c07-5784-92b6-5783b9fc9fbc', '28bc025f-5156-594c-a415-731061b58b49', 'NG', 'NGN', 1350000, 'month', 3, 'learner', 0, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('39de7f61-a817-5a3d-b5df-ea4589b86f1d', '678fcb39-04f5-5daf-9058-154fce3d5835', 'NG', 'NGN', 1950000, 'month', 3, 'learner', 0, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('01322ee8-a180-5ffd-aa70-79a3dd9bf3a1', '79a68bed-5044-556c-93dc-331e8e8bc3d2', 'NG', 'NGN', 2700000, 'month', 3, 'learner', 0, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('8302e887-51e8-51ea-b266-56fe48e42496', '8e80d6e6-3acf-57f2-bd86-529ab58c5207', 'NG', 'NGN', 2250000, 'month', 3, 'account', 0, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('b5476327-7678-5eda-8a19-e94988ecd880', '334c1462-58e6-520d-bc15-d4da9fee04ef', 'NG', 'NGN', 3750000, 'month', 3, 'account', 0, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);
INSERT INTO cat_prices (id, product_id, region_code, currency, amount_minor, billing_interval, interval_count, unit, discount_bps, active_from) VALUES ('9846daa0-ccd0-5db6-a2d8-6ddc9bb60cf2', '9dd2cbf6-38ab-5d60-b63e-1f3b233ded51', 'NG', 'NGN', 1500000, 'month', 3, 'educator', 0, '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor), unit = VALUES(unit), discount_bps = VALUES(discount_bps);

UPDATE cat_products SET features = JSON_MERGE_PATCH(features, '{"modules": {"studymate": "limited", "examprep": "limited", "mindgames": "limited", "olympiad": "daily"}}') WHERE code = 'plan.free';
UPDATE cat_products SET features = JSON_MERGE_PATCH(features, '{"modules": {"studymate": "full", "examprep": "full", "mindgames": "full", "olympiad": "monthly"}}') WHERE code = 'plan.pro';
UPDATE cat_products SET features = JSON_MERGE_PATCH(features, '{"modules": {"studymate": "full", "examprep": "full", "mindgames": "full", "olympiad": "qualifier"}, "tutor_subjects": true}') WHERE code = 'plan.elite';
UPDATE cat_products SET features = JSON_MERGE_PATCH(features, '{"modules": {"studymate": "full", "examprep": "full", "mindgames": "full", "olympiad": "all"}, "tutor_subjects": true, "tutoring_discount_bps": 1000}') WHERE code = 'plan.genius';
UPDATE cat_products SET features = JSON_MERGE_PATCH(features, '{"modules": {"studymate": "full", "examprep": "full", "mindgames": "full", "olympiad": "monthly"}}') WHERE code = 'bulk.family';
UPDATE cat_products SET features = JSON_MERGE_PATCH(features, '{"modules": {"studymate": "full", "examprep": "full", "mindgames": "full", "olympiad": "monthly"}, "tutor_subjects": true}') WHERE code = 'bulk.family_plus';
UPDATE cat_products SET features = JSON_MERGE_PATCH(features, '{"modules": {"studymate": "full", "examprep": "full", "mindgames": "full", "olympiad": "monthly"}}') WHERE code = 'seat.school';
