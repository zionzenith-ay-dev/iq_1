-- IQSkool — Policy versions (drafts until legal review; consent records point here)
--
-- File:    database/seeds/reference/policy_versions.sql
-- Step:    0.4 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Idempotent (upserts with fixed UUIDs) — safe to re-run.
-- Load with: php scripts/db-seed.php

INSERT INTO cns_policy_versions (id, policy, version, jurisdiction, summary, published_at) VALUES ('1955b671-fd2e-57e7-8b60-cf2d11b1ec81', 'privacy', '0.1-draft', 'GLOBAL', 'Privacy notice — draft pending legal review', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE summary = VALUES(summary);
INSERT INTO cns_policy_versions (id, policy, version, jurisdiction, summary, published_at) VALUES ('a4ddb40a-c53b-5fc6-9e89-7afd02a72997', 'terms', '0.1-draft', 'GLOBAL', 'Terms of service — draft pending legal review', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE summary = VALUES(summary);
INSERT INTO cns_policy_versions (id, policy, version, jurisdiction, summary, published_at) VALUES ('e08b50d6-9e31-54c0-96ea-ac10ae1efff5', 'children_privacy', '0.1-draft', 'GLOBAL', 'Children''s privacy notice — draft pending legal review', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE summary = VALUES(summary);
INSERT INTO cns_policy_versions (id, policy, version, jurisdiction, summary, published_at) VALUES ('038997cd-e88b-5f27-a665-cc6727e11091', 'ai_tutor', '0.1-draft', 'GLOBAL', 'AI study buddy consent — draft pending legal review', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE summary = VALUES(summary);
INSERT INTO cns_policy_versions (id, policy, version, jurisdiction, summary, published_at) VALUES ('2e4ef83c-3311-5ff4-8677-1dcca27da701', 'voice_practice', '0.1-draft', 'GLOBAL', 'Voice practice consent — draft pending legal review', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE summary = VALUES(summary);
INSERT INTO cns_policy_versions (id, policy, version, jurisdiction, summary, published_at) VALUES ('56576671-3b0e-5526-833a-05da3d93997c', 'portfolio_public', '0.1-draft', 'GLOBAL', 'Public portfolio consent — draft pending legal review', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE summary = VALUES(summary);
INSERT INTO cns_policy_versions (id, policy, version, jurisdiction, summary, published_at) VALUES ('eeaec79f-9e27-56f2-b48d-ffe2eb602d9f', 'school_share', '0.1-draft', 'GLOBAL', 'Sharing with a school — draft pending legal review', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE summary = VALUES(summary);
