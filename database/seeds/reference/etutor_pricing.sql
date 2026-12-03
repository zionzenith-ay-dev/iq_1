-- IQSkool — eTutoring add-on prices and educator shares (defaults; admins change them at /admin/etutor-pricing)
--
-- File:    database/seeds/reference/etutor_pricing.sql
-- Step:    4.x (docs/etutor-payouts.md)
--
-- STATUS:  Written 2026-12-03. Idempotent: inserts the defaults once and never overwrites a price or share an admin
-- has changed (only labels and order are refreshed). Load with: php scripts/db-seed.php

INSERT INTO en_etutor_prices (code, kind, label, monthly_price_minor, sort) VALUES ('jr-elem', 'cohort', 'Junior elementary (Primary 1–2) class', 1000000, 10)
  ON DUPLICATE KEY UPDATE label = VALUES(label), sort = VALUES(sort);
INSERT INTO en_etutor_prices (code, kind, label, monthly_price_minor, sort) VALUES ('mid-elem', 'cohort', 'Middle elementary (Primary 3–4) class', 1200000, 20)
  ON DUPLICATE KEY UPDATE label = VALUES(label), sort = VALUES(sort);
INSERT INTO en_etutor_prices (code, kind, label, monthly_price_minor, sort) VALUES ('sr-elem', 'cohort', 'Senior elementary (Primary 5–6) class', 1200000, 30)
  ON DUPLICATE KEY UPDATE label = VALUES(label), sort = VALUES(sort);
INSERT INTO en_etutor_prices (code, kind, label, monthly_price_minor, sort) VALUES ('jr-high', 'cohort', 'Junior high (JSS 1–3) class', 1500000, 40)
  ON DUPLICATE KEY UPDATE label = VALUES(label), sort = VALUES(sort);
INSERT INTO en_etutor_prices (code, kind, label, monthly_price_minor, sort) VALUES ('sr-high', 'cohort', 'Senior high (SSS 1–3) class', 1500000, 50)
  ON DUPLICATE KEY UPDATE label = VALUES(label), sort = VALUES(sort);
INSERT INTO en_etutor_prices (code, kind, label, monthly_price_minor, sort) VALUES ('a-level', 'cohort', 'A-Level class', 2000000, 60)
  ON DUPLICATE KEY UPDATE label = VALUES(label), sort = VALUES(sort);
INSERT INTO en_etutor_prices (code, kind, label, monthly_price_minor, sort) VALUES ('private-elem', 'private', 'Private online class — elementary', 4000000, 70)
  ON DUPLICATE KEY UPDATE label = VALUES(label), sort = VALUES(sort);
INSERT INTO en_etutor_prices (code, kind, label, monthly_price_minor, sort) VALUES ('private-high', 'private', 'Private online class — high school and A-Level', 6000000, 80)
  ON DUPLICATE KEY UPDATE label = VALUES(label), sort = VALUES(sort);
INSERT INTO en_etutor_prices (code, kind, label, monthly_price_minor, sort) VALUES ('special', 'surcharge', 'Special-needs private class (added to the private price)', 2000000, 90)
  ON DUPLICATE KEY UPDATE label = VALUES(label), sort = VALUES(sort);

INSERT INTO en_etutor_rates (tier, max_students, own_bps, assigned_bps, register_plan_bps, register_addon_bps, register_months) VALUES ('tier1', 20, 5000, 4000, 1100, 1400, 2)
  ON DUPLICATE KEY UPDATE tier = tier;
INSERT INTO en_etutor_rates (tier, max_students, own_bps, assigned_bps, register_plan_bps, register_addon_bps, register_months) VALUES ('tier2', 16, 4500, 3500, 900, 1200, 2)
  ON DUPLICATE KEY UPDATE tier = tier;
INSERT INTO en_etutor_rates (tier, max_students, own_bps, assigned_bps, register_plan_bps, register_addon_bps, register_months) VALUES ('tier3', 14, 4000, 3000, 700, 1000, 2)
  ON DUPLICATE KEY UPDATE tier = tier;
