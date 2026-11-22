-- IQSkool — DEMO EdNet events, profiles, a community thread and a job post (local and staging only; never production)
--
-- File:    database/seeds/demo/ednet_events.sql
-- Step:    2.4 (docs/a0_dev.md)
--
-- Amina (tutor@demo) offers mentoring; Emeka (teacher@demo) has a profile. Three upcoming events (dates relative to the
-- seed run). Demo Academy is marked verified and posts a Maths teacher vacancy. Names and places are made up.

INSERT INTO en_educator_profiles (id, headline, bio, subjects, levels, state_region, years_teaching, verification, visibility, mentor_available) VALUES ('1533af1b-75e5-5c26-ab50-3e02e777aaf3', 'Maths and physics tutor, 12 years in the classroom', 'I help new teachers plan lessons that build from concrete examples to exam questions.', '["Mathematics", "Physics"]', '["middle-school", "high-school"]', 'Lagos', 12, 'credential_verified', 'network', 1)
  ON DUPLICATE KEY UPDATE headline = VALUES(headline), mentor_available = 1, visibility = 'network';
INSERT INTO en_educator_profiles (id, headline, subjects, levels, state_region, years_teaching, visibility) VALUES ('e2d8dde3-a2ed-57a7-94f3-9147679df535', 'Junior secondary maths teacher', '["Mathematics"]', '["middle-school"]', 'Lagos', 3, 'network')
  ON DUPLICATE KEY UPDATE headline = VALUES(headline);
INSERT INTO en_events (id, title, summary, host, starts_at, minutes, location, online, capacity, cpd_hours, status) VALUES ('d93216e3-0605-57e2-a9c0-b43269d0713b', 'Marking faster with rubrics', 'A practical hour on writing short rubrics and giving feedback learners act on.', 'IQSkool EdNet', DATE_ADD(DATE(UTC_TIMESTAMP()), INTERVAL 86 HOUR), 60, 'Online (link sent to registered teachers)', 1, 200, 1.00, 'scheduled')
  ON DUPLICATE KEY UPDATE starts_at = VALUES(starts_at), status = 'scheduled';
INSERT INTO en_events (id, title, summary, host, starts_at, minutes, location, online, capacity, cpd_hours, status) VALUES ('24e8b09d-5d8c-5021-8658-2f0a72dec4ec', 'Teaching fractions with everyday objects', 'Bring a bag of bottle tops: hands-on ideas for Primary 4 to JSS1.', 'Lagos teachers community', DATE_ADD(DATE(UTC_TIMESTAMP()), INTERVAL 254 HOUR), 90, 'Yaba, Lagos (venue shared with registered teachers)', 0, 40, 1.50, 'scheduled')
  ON DUPLICATE KEY UPDATE starts_at = VALUES(starts_at), status = 'scheduled';
INSERT INTO en_events (id, title, summary, host, starts_at, minutes, location, online, capacity, cpd_hours, status) VALUES ('89906417-d6cf-5c9e-9d30-f1959ec2a924', 'Safeguarding basics for classroom teachers', 'What to notice, how to record it and who to tell.', 'IQSkool safeguarding team', DATE_ADD(DATE(UTC_TIMESTAMP()), INTERVAL 422 HOUR), 60, 'Online (link sent to registered teachers)', 1, NULL, 1.00, 'scheduled')
  ON DUPLICATE KEY UPDATE starts_at = VALUES(starts_at), status = 'scheduled';
INSERT INTO en_posts (id, community_id, author_id, body) VALUES ('3ec3060a-6bd6-573e-b707-aa08b4267cd7', 'd6fad579-cc1e-5fa5-b1f2-700c77c50fe2', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', 'What is the misconception you see most often with negative numbers? Mine: learners think -5 is bigger than -2 because 5 is bigger than 2. A number line on the floor fixes it in one lesson.')
  ON DUPLICATE KEY UPDATE body = VALUES(body);
UPDATE org_organizations SET verified_at = COALESCE(verified_at, UTC_TIMESTAMP(3)) WHERE id = '9018cd13-4567-5ccd-aefe-ab505e34eea2';
INSERT INTO en_job_posts (id, org_id, posted_by, title, description, location, subjects, required_credentials, closes_on) VALUES ('e3871e3d-b275-5ac6-99dc-35b1f9c8578c', '9018cd13-4567-5ccd-aefe-ab505e34eea2', '18dcd5d7-38c1-59fc-97f6-9cdced21f1c2', 'Mathematics teacher (JSS1–JSS3)', 'Demo Academy is looking for a mathematics teacher for junior secondary classes from January. You will plan and teach five classes, set weekly practice on IQSkool and meet parents each term. We offer mentoring, paid CPD time and a supportive department.', 'Lagos', '["Mathematics"]', '[]', DATE_ADD(UTC_DATE(), INTERVAL 30 DAY))
  ON DUPLICATE KEY UPDATE closes_on = VALUES(closes_on), status = 'open';
