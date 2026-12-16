-- IQSkool demo — the specialist dashboard and the compulsory special-kid onboarding (PL-075). Local and staging only.
--
-- specialist@demo.iqskool.com (Halima Specialist, password IQSkool-Demo-2026) is a Platinum tutor approved as a mentor for
-- special needs, so she gets the Specialist dashboard (/specialist). She owns two special-needs programmes.
-- Onboarding samples for each state:
--   Tolu (parent@demo)   — completed with Halima: evaluation, weekly schedule map, track "both" (so special-needs
--                          programmes can be booked for Tolu)
--   Ada (parent@demo)    — session booked with Halima two days from now
--   Kemi (teacher@demo)  — waiting for a specialist (shows on the onboarding desk under Waiting)
-- Safe to re-run.

INSERT INTO acc_users (id, email, display_name, country, birth_year, birth_month, role_primary, status, email_verified_at, terms_accepted_at) VALUES ('62cd7056-ffbd-56ea-84d0-310d01c3df7c', 'specialist@demo.iqskool.com', 'Halima Specialist', 'NG', NULL, NULL, 'tutor', 'active', '2026-11-18 00:00:00', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), status = 'active', email_verified_at = VALUES(email_verified_at);
INSERT INTO acc_credentials (user_id, password_hash, password_set_at) VALUES ('62cd7056-ffbd-56ea-84d0-310d01c3df7c', '$argon2id$v=19$m=65536,t=4,p=1$RG9ZYi9FN1prSTV0ZC9VTg$MdV4X237glUTMo1crxbQQfFd3kKdksnqpHImGwgC7Qg', '2026-11-18 00:00:00')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), failed_attempts = 0, locked_until = NULL;
INSERT INTO org_organizations (id, type, name) VALUES ('c0d0d76b-7782-5a9d-90fc-898dad1e721e', 'tutor_org', 'Halima Specialist')
  ON DUPLICATE KEY UPDATE name = VALUES(name);
INSERT IGNORE INTO org_memberships (org_id, user_id, role) VALUES ('c0d0d76b-7782-5a9d-90fc-898dad1e721e', '62cd7056-ffbd-56ea-84d0-310d01c3df7c', 'tutor');

-- Like every listed tutor she has a signed-off school appraisal and the three required EdNet courses, so the tier
-- check (run when a tutor opens /tutor, and nightly) keeps her listed. Same appraisal scores as tutor@demo: they share
-- the top rank, so both are Platinum (a mentoring tier).
INSERT IGNORE INTO org_memberships (org_id, user_id, role) VALUES ('2e3e417a-d523-5def-9178-afbfc78a4fa1', '62cd7056-ffbd-56ea-84d0-310d01c3df7c', 'tutor');
INSERT INTO en_appraisals (id, org_id, cycle_id, educator_id, appraiser_id, status, ratings, summary, educator_comment, self_submitted_at, manager_signed_at, signed_off_at) VALUES ('79da7758-52f1-54f0-83ed-751ac91c9bc6', '2e3e417a-d523-5def-9178-afbfc78a4fa1', 'c32e0033-34d3-5520-a19b-c3ddd5d98fa1', '62cd7056-ffbd-56ea-84d0-310d01c3df7c', '18dcd5d7-38c1-59fc-97f6-9cdced21f1c2', 'signed_off', '{"self": {"D1.1": 3, "D1.2": 3, "D1.3": 3, "D2.1": 3, "D2.2": 3, "D2.3": 3, "D3.1": 3, "D3.2": 3, "D3.3": 3, "D4.1": 3, "D4.2": 3, "D4.3": 3, "D5.1": 3, "D5.2": 3, "D5.3": 3, "D6.1": 3, "D6.2": 3, "D6.3": 3}, "manager": {"D1.1": 4, "D1.2": 4, "D1.3": 3, "D2.1": 4, "D2.2": 4, "D2.3": 3, "D3.1": 4, "D3.2": 4, "D3.3": 3, "D4.1": 4, "D4.2": 4, "D4.3": 3, "D5.1": 4, "D5.2": 4, "D5.3": 3, "D6.1": 4, "D6.2": 4, "D6.3": 3}}', 'Demo appraisal: strong, consistent practice.', 'Thank you.', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 20 DAY), DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 15 DAY), DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 14 DAY)) ON DUPLICATE KEY UPDATE status = 'signed_off', ratings = VALUES(ratings);
INSERT INTO en_cpd_enrollments (educator_id, course_id, org_id, progress_pct, completed_modules, status, completed_at) VALUES ('62cd7056-ffbd-56ea-84d0-310d01c3df7c', 'ac326139-7770-51a0-bac5-42c244b3da49', '2e3e417a-d523-5def-9178-afbfc78a4fa1', 100, '{"0": {"score": 3, "at": "2026-11-01 10:00:00"}, "1": {"score": 3, "at": "2026-11-01 10:00:00"}, "2": {"score": 3, "at": "2026-11-01 10:00:00"}, "3": {"score": 3, "at": "2026-11-01 10:00:00"}}', 'completed', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 40 DAY)) ON DUPLICATE KEY UPDATE status = 'completed', progress_pct = 100;
INSERT INTO en_cpd_enrollments (educator_id, course_id, org_id, progress_pct, completed_modules, status, completed_at) VALUES ('62cd7056-ffbd-56ea-84d0-310d01c3df7c', '6d167876-8951-5969-be38-dbbc3ae66ae4', '2e3e417a-d523-5def-9178-afbfc78a4fa1', 100, '{"0": {"score": 3, "at": "2026-11-01 10:00:00"}, "1": {"score": 3, "at": "2026-11-01 10:00:00"}, "2": {"score": 3, "at": "2026-11-01 10:00:00"}, "3": {"score": 3, "at": "2026-11-01 10:00:00"}}', 'completed', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 40 DAY)) ON DUPLICATE KEY UPDATE status = 'completed', progress_pct = 100;
INSERT INTO en_cpd_enrollments (educator_id, course_id, org_id, progress_pct, completed_modules, status, completed_at) VALUES ('62cd7056-ffbd-56ea-84d0-310d01c3df7c', 'bb2a5126-8494-57c8-b975-1c2e505d3552', '2e3e417a-d523-5def-9178-afbfc78a4fa1', 100, '{"0": {"score": 3, "at": "2026-11-01 10:00:00"}, "1": {"score": 3, "at": "2026-11-01 10:00:00"}, "2": {"score": 3, "at": "2026-11-01 10:00:00"}, "3": {"score": 3, "at": "2026-11-01 10:00:00"}}', 'completed', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 40 DAY)) ON DUPLICATE KEY UPDATE status = 'completed', progress_pct = 100;

INSERT INTO en_tutors (user_id, headline, bio, exams, subjects, monthly_rate_minor, sessions_per_week, max_students, status, tier, score)
VALUES ('62cd7056-ffbd-56ea-84d0-310d01c3df7c', 'Special educational needs specialist: reading, number sense and focus',
        'I work with children who learn differently, and with their parents. Short, structured sessions, lots of praise, and a plan the family can follow at home.',
        '[]', '["English", "Mathematics"]', 2000000, 2, 12, 'active', 'platinum', 3.67)
ON DUPLICATE KEY UPDATE headline = VALUES(headline), status = 'active', tier = 'platinum', score = 3.67;

INSERT INTO en_mentors (user_id, status, specialisms, statement, tier_at_review, reviewed_by, reviewed_at, review_note)
VALUES ('62cd7056-ffbd-56ea-84d0-310d01c3df7c', 'approved', '["special_needs", "study_skills"]',
        'Sample specialist for the demo. Trained in structured literacy and multisensory maths; supports learners with dyslexia, dyscalculia and ADHD.',
        'platinum', '4186c326-04e9-5dd9-a0a2-d18feb627554', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 10 DAY), 'Sample approval for the demo.')
ON DUPLICATE KEY UPDATE status = 'approved', specialisms = VALUES(specialisms);

INSERT INTO en_mentor_offers (id, tutor_user_id, title, summary, audience, subject, areas, description, hourly_rate_minor, session_minutes, max_mentees, status, sort_order) VALUES
  ('3716cdb7-ba96-56fa-91a0-227c4f5fe97f', '62cd7056-ffbd-56ea-84d0-310d01c3df7c', 'Structured reading for dyslexia',
   'Step-by-step phonics and reading fluency for children with dyslexia, after onboarding.', 'special_needs', 'English', '["academic", "study_habits"]',
   'Structured, multisensory reading sessions: sounds, blending, spelling patterns and fluency. Each session ends with a short game and a 10-minute home activity for the family.',
   1800000, 45, 6, 'open', 20),
  ('e0970e30-52be-599a-93da-d3334a27fc28', '62cd7056-ffbd-56ea-84d0-310d01c3df7c', 'Focus and learning habits (ADHD)',
   'General learning training: attention, routines and working memory, built around the child’s schedule.', 'special_needs', NULL, '["study_habits", "wellbeing"]',
   'General learning training for children with ADHD: short focus blocks, movement breaks, visual timetables and memory games, with a weekly check-in for parents.',
   1800000, 30, 6, 'open', 25)
ON DUPLICATE KEY UPDATE title = VALUES(title), summary = VALUES(summary), description = VALUES(description), status = 'open';

INSERT INTO en_special_onboarding (id, learner_id, guardian_user_id, specialist_user_id, needs, concerns, availability, status, scheduled_at, meeting_link, evaluation, schedule_map, track, completed_at) VALUES
  ('7ff475e3-e73a-512d-8632-3b22a940a852', '2461c84f-ba83-566a-882b-0a9db2d7a100', '437c8f49-c842-52a4-99f5-164e492c5b74', '62cd7056-ffbd-56ea-84d0-310d01c3df7c',
   '["dyscalculia", "processing"]', 'Sample: gets anxious with word problems and timed tests.', '["tue_evening", "thu_evening", "sat_morning"]', 'completed',
   DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 12 DAY), NULL,
   'Sample evaluation. Tolu reasons well when numbers are shown with objects or drawings, but loses track in multi-step word problems and freezes under time pressure. Strengths: careful, persistent, good at patterns. First month: number sense with visual models, one strategy for word problems, untimed practice first.',
   '{"slots": ["tue_evening", "thu_evening", "sat_morning"], "per_week": 2, "minutes": 45}', 'both', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 12 DAY)),
  ('44c41536-7213-538b-98e4-08ec5e554b99', 'a76c91a4-d21e-50cb-86f7-7015496d4949', '437c8f49-c842-52a4-99f5-164e492c5b74', '62cd7056-ffbd-56ea-84d0-310d01c3df7c',
   '["adhd"]', 'Sample: finds it hard to sit still for more than ten minutes.', '["mon_afternoon", "wed_afternoon", "sat_morning"]', 'scheduled',
   DATE_ADD(DATE(UTC_TIMESTAMP(3)), INTERVAL 2 DAY) + INTERVAL 15 HOUR, 'https://meet.example.com/iqskool-onboarding-demo', NULL, NULL, NULL, NULL),
  ('3fb0f699-4306-52ca-a0b8-6f36def93e17', '6addea38-579d-5659-9cc8-f215565eab70', 'e2d8dde3-a2ed-57a7-94f3-9147679df535', NULL,
   '["dyslexia"]', 'Sample: reverses letters and avoids reading aloud.', '["tue_afternoon", "fri_afternoon"]', 'requested',
   NULL, NULL, NULL, NULL, NULL, NULL)
ON DUPLICATE KEY UPDATE status = VALUES(status), specialist_user_id = VALUES(specialist_user_id), scheduled_at = VALUES(scheduled_at), evaluation = VALUES(evaluation),
  schedule_map = VALUES(schedule_map), track = VALUES(track), completed_at = VALUES(completed_at), needs = VALUES(needs), availability = VALUES(availability);
