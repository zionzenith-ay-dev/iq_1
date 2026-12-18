-- IQSkool — DEMO TechKids progress (local and staging only; never production)
--
-- File:    database/seeds/demo/techkids_sample.sql
-- Step:    1.3 TechKids (learner dashboard)
--
-- Tolu (Elite): Python modules 1–2 passed, Web Design module 1 passed. Kemi (Free): Scratch module 1 passed (the
-- free taster; modules 2–6 need Pro). Inserted from the profiles and courses (INSERT … SELECT). Safe to re-run.

INSERT INTO tk_enrollments (org_id, learner_id, course_id, status, progress_pct, completed_modules, started_at)
SELECT p.org_id, p.id, c.id, 'active', x.pct, x.done, DATE_SUB(UTC_TIMESTAMP(3), INTERVAL x.days_ago DAY)
FROM prf_learner_profiles p JOIN (
  SELECT '2461c84f-ba83-566a-882b-0a9db2d7a100' AS learner, 'python' AS slug, 25 AS pct, '{"0": {"score": 3, "at": "2026-11-10 16:00:00"}, "1": {"score": 2, "at": "2026-11-14 16:30:00"}}' AS done, 10 AS days_ago
  UNION ALL SELECT '2461c84f-ba83-566a-882b-0a9db2d7a100', 'web-design', 12.5, '{"0": {"score": 3, "at": "2026-11-16 17:00:00"}}', 3
  UNION ALL SELECT '6addea38-579d-5659-9cc8-f215565eab70', 'scratch', 16.7, '{"0": {"score": 3, "at": "2026-11-15 15:00:00"}}', 4
) x ON x.learner = p.id JOIN tk_courses c ON c.slug = x.slug
ON DUPLICATE KEY UPDATE progress_pct = VALUES(progress_pct), completed_modules = VALUES(completed_modules), status = 'active', completed_at = NULL;

DELETE FROM an_learning_events WHERE JSON_VALUE(props, '$.demo') = 'techkids';

INSERT INTO an_learning_events (id, event_time, org_id, subject_pseudo_id, band, country, module, verb, object_type, object_id, success, score, duration_ms, props)
SELECT UUID(), DATE_SUB(UTC_TIMESTAMP(3), INTERVAL x.days_ago DAY), p.org_id, p.pseudo_id, p.band, 'NG', 'techkids', 'passed', 'module', x.obj, 1, 3, x.minutes * 60000,
       JSON_OBJECT('subject', 'techkids', 'course', x.slug, 'title', x.title, 'demo', 'techkids')
FROM prf_learner_profiles p JOIN (
  SELECT '2461c84f-ba83-566a-882b-0a9db2d7a100' AS learner, 'python' AS slug, 'python:0' AS obj, 'Hello Python: print, input, variables' AS title, 35 AS minutes, 8 AS days_ago
  UNION ALL SELECT '2461c84f-ba83-566a-882b-0a9db2d7a100', 'python', 'python:1', 'Decisions: if, elif, else', 35, 4
  UNION ALL SELECT '2461c84f-ba83-566a-882b-0a9db2d7a100', 'web-design', 'web-design:0', 'How the web works', 30, 2
  UNION ALL SELECT '6addea38-579d-5659-9cc8-f215565eab70', 'scratch', 'scratch:0', 'Meet Scratch: sprites, stage, blocks', 30, 3
) x ON x.learner = p.id;
