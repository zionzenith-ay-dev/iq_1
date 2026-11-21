-- IQSkool — DEMO Olympiad contests open now (local and staging only; never production)
--
-- File:    database/seeds/demo/olympiad_contests.sql
-- Step:    3.1 (docs/a0_dev.md)
--
-- A Maths challenge for 12–14s (Tolu, learner@demo) and one for 8–11s (Chidi, family@demo), open from yesterday for
-- 30 days, free, secure mode. Problems are original. Dates are relative to the seed run.

INSERT INTO ol_contests (id, season_id, name, kind, subject, division, region_scope, starts_at, ends_at, max_score, entry_fee_minor, rules, status) VALUES ('b12c2c64-68f5-54d7-a615-a436caa87b74', (SELECT id FROM ol_seasons ORDER BY starts_on DESC LIMIT 1), 'December Maths Challenge (demo)', 'monthly', 'MATH', 'teen', 'national', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 1 DAY), DATE_ADD(UTC_TIMESTAMP(3), INTERVAL 30 DAY), 9, 0, '{"minutes": 20, "secure": true}', 'live')
  ON DUPLICATE KEY UPDATE starts_at = VALUES(starts_at), ends_at = VALUES(ends_at), status = 'live';
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('b12c2c64-68f5-54d7-a615-a436caa87b74', 1, 'mcq', '{"q": "What is 15% of 80?", "options": ["10", "12", "14", "16"], "answer": 1, "explain": "10% of 80 is 8 and 5% is 4, so 15% is 12."}', 1)
  ON DUPLICATE KEY UPDATE body = VALUES(body), points = VALUES(points);
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('b12c2c64-68f5-54d7-a615-a436caa87b74', 2, 'mcq', '{"q": "Solve 3x + 5 = 20.", "options": ["x = 3", "x = 5", "x = 7", "x = 15"], "answer": 1, "explain": "Subtract 5: 3x = 15, then divide by 3: x = 5."}', 1)
  ON DUPLICATE KEY UPDATE body = VALUES(body), points = VALUES(points);
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('b12c2c64-68f5-54d7-a615-a436caa87b74', 3, 'numeric', '{"q": "A rectangle is 7 cm long and 4 cm wide. What is its area in square centimetres?", "answer": 28, "explain": "Area = length × width = 7 × 4 = 28 cm²."}', 2)
  ON DUPLICATE KEY UPDATE body = VALUES(body), points = VALUES(points);
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('b12c2c64-68f5-54d7-a615-a436caa87b74', 4, 'mcq', '{"q": "Which of these is a prime number?", "options": ["21", "27", "29", "33"], "answer": 2, "explain": "29 has no factors other than 1 and itself; 21 = 3 × 7, 27 = 3 × 9, 33 = 3 × 11."}', 1)
  ON DUPLICATE KEY UPDATE body = VALUES(body), points = VALUES(points);
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('b12c2c64-68f5-54d7-a615-a436caa87b74', 5, 'numeric', '{"q": "What is the next number in the sequence 2, 6, 18, 54, …?", "answer": 162, "explain": "Each number is 3 times the one before: 54 × 3 = 162."}', 2)
  ON DUPLICATE KEY UPDATE body = VALUES(body), points = VALUES(points);
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('b12c2c64-68f5-54d7-a615-a436caa87b74', 6, 'mcq', '{"q": "Two angles of a triangle are 50° and 60°. What is the third angle?", "options": ["60°", "70°", "80°", "90°"], "answer": 1, "explain": "Angles in a triangle add up to 180°: 180 − 50 − 60 = 70°."}', 2)
  ON DUPLICATE KEY UPDATE body = VALUES(body), points = VALUES(points);
INSERT INTO ol_contests (id, season_id, name, kind, subject, division, region_scope, starts_at, ends_at, max_score, entry_fee_minor, rules, status) VALUES ('890108ba-0b34-50d5-bf8d-604a0ac67d80', (SELECT id FROM ol_seasons ORDER BY starts_on DESC LIMIT 1), 'December Junior Maths (demo)', 'monthly', 'MATH', 'junior', 'national', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 1 DAY), DATE_ADD(UTC_TIMESTAMP(3), INTERVAL 30 DAY), 5, 0, '{"minutes": 15, "secure": true}', 'live')
  ON DUPLICATE KEY UPDATE starts_at = VALUES(starts_at), ends_at = VALUES(ends_at), status = 'live';
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('890108ba-0b34-50d5-bf8d-604a0ac67d80', 1, 'mcq', '{"q": "What is 7 × 8?", "options": ["54", "56", "63", "64"], "answer": 1, "explain": "7 × 8 = 56."}', 1)
  ON DUPLICATE KEY UPDATE body = VALUES(body), points = VALUES(points);
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('890108ba-0b34-50d5-bf8d-604a0ac67d80', 2, 'numeric', '{"q": "Ada has 24 sweets and shares them equally among 4 friends. How many sweets does each friend get?", "answer": 6, "explain": "24 ÷ 4 = 6."}', 1)
  ON DUPLICATE KEY UPDATE body = VALUES(body), points = VALUES(points);
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('890108ba-0b34-50d5-bf8d-604a0ac67d80', 3, 'mcq', '{"q": "Which fraction is the same as one half?", "options": ["2/3", "3/6", "1/3", "3/4"], "answer": 1, "explain": "3/6 simplifies to 1/2 (divide top and bottom by 3)."}', 1)
  ON DUPLICATE KEY UPDATE body = VALUES(body), points = VALUES(points);
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('890108ba-0b34-50d5-bf8d-604a0ac67d80', 4, 'numeric', '{"q": "What is 125 + 375?", "answer": 500, "explain": "125 + 375 = 500."}', 1)
  ON DUPLICATE KEY UPDATE body = VALUES(body), points = VALUES(points);
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('890108ba-0b34-50d5-bf8d-604a0ac67d80', 5, 'mcq', '{"q": "How many sides does a hexagon have?", "options": ["5", "6", "7", "8"], "answer": 1, "explain": "A hexagon has 6 sides."}', 1)
  ON DUPLICATE KEY UPDATE body = VALUES(body), points = VALUES(points);
