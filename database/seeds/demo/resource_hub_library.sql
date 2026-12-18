-- IQSkool — Demo library: the JSS 1 eWorkbook in the demo learner's library (as if a parent bought it)
--
-- File:    database/seeds/demo/resource_hub_library.sql   (runs after resource_hub_samples.sql)
-- Step:    2.7 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Idempotent (fixed UUID, upsert). Local and staging only.

INSERT INTO rs_library_items (id, org_id, learner_id, user_id, item_id, source, granted_by, expires_at)
SELECT '5c1e2f7a-1b2c-5d3e-9f40-1a2b3c4d5e6f', p.org_id, p.id, NULL, i.id, 'purchase', NULL, DATE_ADD(UTC_TIMESTAMP(3), INTERVAL 3 MONTH)
FROM prf_learner_profiles p JOIN rs_items i ON i.slug = 'sample-jss1-maths-workbook'
WHERE p.id = '2461c84f-ba83-566a-882b-0a9db2d7a100'
ON DUPLICATE KEY UPDATE expires_at = VALUES(expires_at);
