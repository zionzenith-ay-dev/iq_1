-- IQSkool — demo: TechKids course add-ons owned by the demo learner (learner@demo.iqskool.com)
--
-- File:    database/seeds/demo/techkids_addons.sql
-- Step:    1.3 (docs/a0_dev.md) · PL-064
--
-- TechKids courses are premium add-ons (one-off fee per learner, bought from /cart). This sample gives the demo learner
-- three courses (Scratch, Python and Web Design) so every module of those can be tried. Source 'demo', no invoice.
-- Demo data only (refused in production). Idempotent (fixed UUIDs). Load with: php scripts/db-seed.php --demo

INSERT INTO bil_entitlements (id, org_id, learner_id, feature, limits, source, invoice_id, starts_at, expires_at) VALUES
('d8ecf552-fdf2-58d2-8ceb-c058b5b2bbae', 'd6d47202-a3ea-5505-a4b7-2cfa6fe3607d', '2461c84f-ba83-566a-882b-0a9db2d7a100', 'techkids:scratch', '{"course": "scratch", "demo": true}', 'demo', NULL, '2026-11-20 09:00:00', NULL),
('a1d2dea4-4dd7-561a-9f46-cbfd992d2290', 'd6d47202-a3ea-5505-a4b7-2cfa6fe3607d', '2461c84f-ba83-566a-882b-0a9db2d7a100', 'techkids:python', '{"course": "python", "demo": true}', 'demo', NULL, '2026-11-20 09:00:00', NULL),
('fe87c0b4-4cd6-5794-99c0-f2841cb52f4e', 'd6d47202-a3ea-5505-a4b7-2cfa6fe3607d', '2461c84f-ba83-566a-882b-0a9db2d7a100', 'techkids:web-design', '{"course": "web-design", "demo": true}', 'demo', NULL, '2026-11-20 09:00:00', NULL)
  ON DUPLICATE KEY UPDATE feature = VALUES(feature), limits = VALUES(limits), starts_at = VALUES(starts_at), expires_at = VALUES(expires_at);
