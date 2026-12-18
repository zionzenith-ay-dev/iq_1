-- IQSkool — DEMO StudyMate progress (local and staging only; never production)
--
-- File:    database/seeds/demo/studymate_sample.sql
-- Step:    1.2 StudyMate (learner dashboard)
--
-- Tolu (14, Middle School, Elite plan): Mathematics topics 1–3 mastered, topic 4 lesson read and practised at 60%;
-- Basic Science topic 1 mastered and topic 2 lesson read. Kemi (8, Elementary, Free): Mathematics topic 1 practised
-- at 80% (mastered); topic 2 is locked on Free. Ada (6, Elementary, Free): English topic 1 lesson read.
-- Rows are inserted from the learner profiles (INSERT … SELECT), so nothing is written if users_per_role hasn't run.
-- Matching learning events are written so reports show minutes, accuracy and mastered topics. Safe to re-run.

INSERT INTO sm_topic_progress (learner_id, org_id, level_code, subject_code, topic_code, lesson_done_at, attempts, best_pct, last_pct, mastered_at)
SELECT p.id, p.org_id, x.level_code, x.subject_code, x.topic_code, DATE_SUB(UTC_TIMESTAMP(3), INTERVAL x.days_ago DAY), x.attempts, x.best_pct, x.last_pct,
       IF(x.mastered = 1, DATE_SUB(UTC_TIMESTAMP(3), INTERVAL x.days_ago DAY), NULL)
FROM prf_learner_profiles p JOIN (
  SELECT '2461c84f-ba83-566a-882b-0a9db2d7a100' AS learner, 'middle-school' AS level_code, 'mathematics' AS subject_code, 'whole-numbers-and-number-bases' AS topic_code, 9 AS days_ago, 2 AS attempts, 100 AS best_pct, 100 AS last_pct, 1 AS mastered
  UNION ALL SELECT '2461c84f-ba83-566a-882b-0a9db2d7a100', 'middle-school', 'mathematics', 'fractions-decimals-and-percentages', 6, 1, 80, 80, 1
  UNION ALL SELECT '2461c84f-ba83-566a-882b-0a9db2d7a100', 'middle-school', 'mathematics', 'ratio-proportion-and-rates', 3, 2, 100, 100, 1
  UNION ALL SELECT '2461c84f-ba83-566a-882b-0a9db2d7a100', 'middle-school', 'mathematics', 'algebraic-expressions', 1, 1, 60, 60, 0
  UNION ALL SELECT '2461c84f-ba83-566a-882b-0a9db2d7a100', 'middle-school', 'basic-science', 'living-things-and-cells', 4, 1, 100, 100, 1
  UNION ALL SELECT '2461c84f-ba83-566a-882b-0a9db2d7a100', 'middle-school', 'basic-science', 'human-body-systems', 0, 0, NULL, NULL, 0
  UNION ALL SELECT '6addea38-579d-5659-9cc8-f215565eab70', 'elementary', 'mathematics', 'numbers-and-place-value', 2, 2, 80, 80, 1
  UNION ALL SELECT 'a76c91a4-d21e-50cb-86f7-7015496d4949', 'elementary', 'english-language', 'phonics-and-reading', 1, 0, NULL, NULL, 0
) x ON x.learner = p.id
ON DUPLICATE KEY UPDATE lesson_done_at = VALUES(lesson_done_at), attempts = VALUES(attempts), best_pct = VALUES(best_pct), last_pct = VALUES(last_pct), mastered_at = VALUES(mastered_at);

DELETE FROM an_learning_events WHERE JSON_VALUE(props, '$.demo') = 'studymate';

-- Lessons read (20 minutes each) and mastered topics.
INSERT INTO an_learning_events (id, event_time, org_id, subject_pseudo_id, band, country, module, verb, object_type, object_id, success, score, duration_ms, props)
SELECT UUID(), DATE_SUB(t.lesson_done_at, INTERVAL 25 MINUTE), p.org_id, p.pseudo_id, p.band, 'NG', 'studymate', 'completed', 'lesson', CONCAT(t.subject_code, ':', t.topic_code), 1, NULL, 1200000,
       JSON_OBJECT('subject', t.subject_code, 'level', t.level_code, 'demo', 'studymate')
FROM sm_topic_progress t JOIN prf_learner_profiles p ON p.id = t.learner_id
WHERE t.learner_id IN ('2461c84f-ba83-566a-882b-0a9db2d7a100', '6addea38-579d-5659-9cc8-f215565eab70', 'a76c91a4-d21e-50cb-86f7-7015496d4949') AND t.lesson_done_at IS NOT NULL;

INSERT INTO an_learning_events (id, event_time, org_id, subject_pseudo_id, band, country, module, verb, object_type, object_id, success, score, duration_ms, props)
SELECT UUID(), t.mastered_at, p.org_id, p.pseudo_id, p.band, 'NG', 'studymate', 'mastered', 'topic', CONCAT(t.subject_code, ':', t.topic_code), 1, t.best_pct, 0,
       JSON_OBJECT('subject', t.subject_code, 'level', t.level_code, 'demo', 'studymate')
FROM sm_topic_progress t JOIN prf_learner_profiles p ON p.id = t.learner_id
WHERE t.learner_id IN ('2461c84f-ba83-566a-882b-0a9db2d7a100', '6addea38-579d-5659-9cc8-f215565eab70', 'a76c91a4-d21e-50cb-86f7-7015496d4949') AND t.mastered_at IS NOT NULL;

-- Five practice answers per practised topic: correct answers in proportion to the last score.
INSERT INTO an_learning_events (id, event_time, org_id, subject_pseudo_id, band, country, module, verb, object_type, object_id, success, score, duration_ms, props)
SELECT UUID(), DATE_SUB(COALESCE(t.lesson_done_at, t.updated_at), INTERVAL (10 - n.i) MINUTE), p.org_id, p.pseudo_id, p.band, 'NG', 'studymate', 'attempted', 'item',
       CONCAT(t.subject_code, ':', t.topic_code, ':', n.i), IF(n.i < ROUND(t.last_pct / 20), 1, 0), NULL, 45000,
       JSON_OBJECT('subject', t.subject_code, 'level', t.level_code, 'demo', 'studymate')
FROM sm_topic_progress t JOIN prf_learner_profiles p ON p.id = t.learner_id
JOIN (SELECT 0 AS i UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4) n
WHERE t.learner_id IN ('2461c84f-ba83-566a-882b-0a9db2d7a100', '6addea38-579d-5659-9cc8-f215565eab70', 'a76c91a4-d21e-50cb-86f7-7015496d4949') AND t.last_pct IS NOT NULL;
