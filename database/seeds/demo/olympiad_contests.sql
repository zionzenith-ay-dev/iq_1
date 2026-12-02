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

-- Public pages (step 3.1): slugs for the demo contests.
UPDATE ol_contests SET slug = 'december-maths-challenge-demo' WHERE id = 'b12c2c64-68f5-54d7-a615-a436caa87b74';
UPDATE ol_contests SET slug = 'junior-maths-challenge-demo' WHERE id = '890108ba-0b34-50d5-bf8d-604a0ac67d80';

-- Judging (step 3.1): a teen problem-solving round with one written answer, open now for 30 days; judge@demo is head judge
-- of every demo contest; one approved sponsor.
INSERT INTO ol_contests (id, season_id, name, slug, kind, subject, division, region_scope, starts_at, ends_at, max_score, entry_fee_minor, rules, status) VALUES ('ecb6ec44-bc65-5dff-ac78-dca09f8c95c5', (SELECT id FROM ol_seasons ORDER BY starts_on DESC LIMIT 1), 'Problem-solving round (demo)', 'problem-solving-round-demo', 'weekly', 'MATH', 'teen', 'national', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 1 DAY), DATE_ADD(UTC_TIMESTAMP(3), INTERVAL 30 DAY), 7, 0, '{"minutes": 30, "secure": true}', 'live')
  ON DUPLICATE KEY UPDATE starts_at = VALUES(starts_at), ends_at = VALUES(ends_at), status = 'live', slug = VALUES(slug);
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('ecb6ec44-bc65-5dff-ac78-dca09f8c95c5', 1, 'mcq', '{"q": "A shop sells 3 pens for ₦240. How much do 5 pens cost?", "options": ["₦300", "₦400", "₦480", "₦360"], "answer": 1, "explain": "One pen costs ₦80, so 5 pens cost ₦400."}', 1)
  ON DUPLICATE KEY UPDATE kind = VALUES(kind), body = VALUES(body), points = VALUES(points);
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('ecb6ec44-bc65-5dff-ac78-dca09f8c95c5', 2, 'numeric', '{"q": "What is the smallest whole number that leaves remainder 1 when divided by 2, 3 and 4?", "answer": 13, "explain": "12 is divisible by 2, 3 and 4, so 13 leaves remainder 1."}', 1)
  ON DUPLICATE KEY UPDATE kind = VALUES(kind), body = VALUES(body), points = VALUES(points);
INSERT INTO ol_contest_problems (contest_id, position, kind, body, points) VALUES ('ecb6ec44-bc65-5dff-ac78-dca09f8c95c5', 3, 'written', '{"q": "Explain why the sum of any two odd numbers is always even. Use words or algebra.", "rubric": "5 points: writes odd numbers as 2a+1 and 2b+1 (2), adds to 2a+2b+2 (1), factorises as 2(a+b+1) (1), concludes it is even (1). Clear examples only: up to 2 points.", "explain": "(2a+1)+(2b+1) = 2(a+b+1), a multiple of 2."}', 5)
  ON DUPLICATE KEY UPDATE kind = VALUES(kind), body = VALUES(body), points = VALUES(points);
INSERT IGNORE INTO ol_judges (contest_id, user_id, role) VALUES ('b12c2c64-68f5-54d7-a615-a436caa87b74', 'f01a769e-65ad-56b0-883e-62d3b2b8fbc8', 'head');
INSERT IGNORE INTO ol_judges (contest_id, user_id, role) VALUES ('890108ba-0b34-50d5-bf8d-604a0ac67d80', 'f01a769e-65ad-56b0-883e-62d3b2b8fbc8', 'head');
INSERT IGNORE INTO ol_judges (contest_id, user_id, role) VALUES ('ecb6ec44-bc65-5dff-ac78-dca09f8c95c5', 'f01a769e-65ad-56b0-883e-62d3b2b8fbc8', 'head');
INSERT INTO ol_sponsors (id, name, website, tier, contest_id, approved_at) VALUES ('aca942cb-d6bd-5634-ab27-6c45f8f3a7c2', 'Bright Futures Foundation (demo)', 'https://example.org', 'partner', 'ecb6ec44-bc65-5dff-ac78-dca09f8c95c5', UTC_TIMESTAMP(3))
  ON DUPLICATE KEY UPDATE approved_at = VALUES(approved_at);
