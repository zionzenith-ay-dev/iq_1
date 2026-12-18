-- IQSkool — DEMO annual Olympiad qualifier and special competitions (local and staging only; never production)
--
-- File:    database/seeds/demo/olympiad_annual_special.sql
-- Step:    3.1 (docs/a0_dev.md)
--
-- The Olympiad has the annual Olympiad (a season's qualifier rounds and national final) and special competitions
-- (one-off events). This adds a first qualifier of the demo season for 12–14s, opening in 30 days, and an Independence
-- Day special for 12–14s and one for 8–11s, opening in 3 days. All free; problems are original. Dates are relative to
-- the seed run.

INSERT INTO ol_contests (id, season_id, name, kind, subject, division, region_scope, starts_at, ends_at, max_score, entry_fee_minor, rules, status) VALUES ('170c0071-1c9c-5ac2-8bde-37df9b181fdc', (SELECT id FROM ol_seasons ORDER BY starts_on DESC LIMIT 1), 'IQSkool Olympiad 2026/27 — Qualifier 1 (demo)', 'qualifier', 'GENERAL', 'teen', 'national', DATE_ADD(UTC_TIMESTAMP(3), INTERVAL 30 DAY), DATE_ADD(UTC_TIMESTAMP(3), INTERVAL 37 DAY), 4, 0, '{"minutes": 30, "secure": true}', 'scheduled')
  ON DUPLICATE KEY UPDATE starts_at = VALUES(starts_at), ends_at = VALUES(ends_at), status = 'scheduled';
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('170c0071-1c9c-5ac2-8bde-37df9b181fdc', 1, 'mcq', '{"q": "A train leaves at 09:45 and arrives at 13:20. How long is the journey?", "options": ["3 h 25 min", "3 h 35 min", "4 h 25 min", "3 h 75 min"], "answer": 1, "explain": "09:45 to 13:45 is 4 hours; 13:20 is 25 minutes earlier, so 3 h 35 min."}', 2)
  ON DUPLICATE KEY UPDATE body = VALUES(body), points = VALUES(points);
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('170c0071-1c9c-5ac2-8bde-37df9b181fdc', 2, 'numeric', '{"q": "The mean of five numbers is 12. Four of them are 10, 11, 13 and 14. What is the fifth?", "answer": 12, "explain": "The total is 5 × 12 = 60; 60 − (10 + 11 + 13 + 14) = 12."}', 2)
  ON DUPLICATE KEY UPDATE body = VALUES(body), points = VALUES(points);

INSERT INTO ol_contests (id, season_id, name, kind, subject, division, region_scope, starts_at, ends_at, max_score, entry_fee_minor, rules, status) VALUES ('e1071421-e5ca-55b8-98ea-b99dd7fca2ae', NULL, 'Independence Day Science Special (demo)', 'special', 'SCIENCE', 'teen', 'national', DATE_ADD(UTC_TIMESTAMP(3), INTERVAL 3 DAY), DATE_ADD(UTC_TIMESTAMP(3), INTERVAL 10 DAY), 3, 0, '{"minutes": 15, "secure": true}', 'scheduled')
  ON DUPLICATE KEY UPDATE starts_at = VALUES(starts_at), ends_at = VALUES(ends_at), status = 'scheduled';
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('e1071421-e5ca-55b8-98ea-b99dd7fca2ae', 1, 'mcq', '{"q": "Which gas do plants take in to make food by photosynthesis?", "options": ["Oxygen", "Carbon dioxide", "Nitrogen", "Hydrogen"], "answer": 1, "explain": "Plants use carbon dioxide and water, with light energy, to make glucose and release oxygen."}', 1)
  ON DUPLICATE KEY UPDATE body = VALUES(body), points = VALUES(points);
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('e1071421-e5ca-55b8-98ea-b99dd7fca2ae', 2, 'numeric', '{"q": "A car travels 150 km in 2.5 hours. What is its average speed in km/h?", "answer": 60, "explain": "Speed = distance ÷ time = 150 ÷ 2.5 = 60 km/h."}', 2)
  ON DUPLICATE KEY UPDATE body = VALUES(body), points = VALUES(points);

INSERT INTO ol_contests (id, season_id, name, kind, subject, division, region_scope, starts_at, ends_at, max_score, entry_fee_minor, rules, status) VALUES ('998e515e-69ae-5f52-9553-c8a17af41416', NULL, 'Independence Day Junior Special (demo)', 'special', 'GENERAL', 'junior', 'national', DATE_ADD(UTC_TIMESTAMP(3), INTERVAL 3 DAY), DATE_ADD(UTC_TIMESTAMP(3), INTERVAL 10 DAY), 2, 0, '{"minutes": 10, "secure": true}', 'scheduled')
  ON DUPLICATE KEY UPDATE starts_at = VALUES(starts_at), ends_at = VALUES(ends_at), status = 'scheduled';
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('998e515e-69ae-5f52-9553-c8a17af41416', 1, 'mcq', '{"q": "Nigeria became independent on 1 October in which year?", "options": ["1957", "1960", "1963", "1966"], "answer": 1, "explain": "Nigeria gained independence on 1 October 1960."}', 1)
  ON DUPLICATE KEY UPDATE body = VALUES(body), points = VALUES(points);
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('998e515e-69ae-5f52-9553-c8a17af41416', 2, 'numeric', '{"q": "How many sides do 3 triangles and 2 squares have altogether?", "answer": 17, "explain": "3 × 3 = 9 and 2 × 4 = 8; 9 + 8 = 17."}', 1)
  ON DUPLICATE KEY UPDATE body = VALUES(body), points = VALUES(points);
