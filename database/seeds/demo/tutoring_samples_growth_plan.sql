-- IQSkool demo — mentoring growth plan (PL-071). Development areas on the existing programmes, a "Future pathways"
-- programme by tutor@demo, an active mentoring for Tolu (paid by parent@demo) with three completed sessions and one
-- upcoming, and a filled-in growth plan: strength discovery, interests, hopes, focus areas, goals, training,
-- opportunities and milestones. Sample data for the demo only. Loaded after tutoring_samples_escrow.sql.

UPDATE en_mentor_offers SET areas = '["academic", "study_habits", "wellbeing"]' WHERE id = '0ba1041c-91ae-512d-a76d-ec7370342570';
UPDATE en_mentor_offers SET areas = '["academic", "talent", "skills", "character"]' WHERE id = 'f30738c6-eec0-5f93-ab4a-b36eb45f9901';

INSERT INTO en_mentor_offers (id, tutor_user_id, title, audience, subject, areas, description, hourly_rate_minor, session_minutes, max_mentees, status) VALUES
  ('7fbc87b9-8114-5b7f-b28a-22100f0d76c5', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', 'Future pathways: strengths, careers and subject choices', 'career', NULL,
   '["skills", "talent", "career", "course_field", "study_habits", "character"]',
   'For JSS2 to SS1 learners: we discover strengths through activities and conversation, explore careers that fit, choose a senior secondary stream and the WAEC/JAMB subject combination, and build a training plan with real opportunities to aim for. Parents get the growth plan after every session.',
   1800000, 60, 5, 'open')
ON DUPLICATE KEY UPDATE areas = VALUES(areas), status = 'open';

INSERT INTO en_mentor_subscriptions (id, offer_id, tutor_user_id, learner_id, payer_user_id, hours_per_month, months, hourly_rate_minor, total_minor, platform_fee_bps, needs_note, status, starts_on, ends_on) VALUES
  ('fa8fcb07-1ff8-51c9-b728-b72ca3b4bff3', '7fbc87b9-8114-5b7f-b28a-22100f0d76c5', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', '2461c84f-ba83-566a-882b-0a9db2d7a100', '437c8f49-c842-52a4-99f5-164e492c5b74', 2, 3, 1800000, 10800000, 1500,
   'Tolu loves building things on the computer and drawing. We would like help choosing between science and arts before SS1.', 'active',
   DATE_SUB(UTC_DATE(), INTERVAL 30 DAY), DATE_ADD(UTC_DATE(), INTERVAL 60 DAY))
ON DUPLICATE KEY UPDATE status = 'active', ends_on = VALUES(ends_on);

INSERT INTO en_mentor_sessions (id, subscription_id, tutor_user_id, learner_id, starts_at, minutes, topic, meeting_link, status, notes, completed_at) VALUES
  ('9e989b5b-0128-5035-ac33-e9e03a87fb0c', 'fa8fcb07-1ff8-51c9-b728-b72ca3b4bff3', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', '2461c84f-ba83-566a-882b-0a9db2d7a100', DATE_ADD(UTC_TIMESTAMP(3), INTERVAL -28 DAY), 60, 'Strength discovery: activities and interests', NULL, 'completed', 'Tolu enjoyed the logic puzzles and the design task most; strong pattern spotting, quick with digital tools, quieter in group talk.', DATE_ADD(UTC_TIMESTAMP(3), INTERVAL -28 DAY)),
  ('27ef4869-16d5-5b68-8e0b-730397a7c612', 'fa8fcb07-1ff8-51c9-b728-b72ca3b4bff3', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', '2461c84f-ba83-566a-882b-0a9db2d7a100', DATE_ADD(UTC_TIMESTAMP(3), INTERVAL -14 DAY), 60, 'Careers that fit: exploring three paths', NULL, 'completed', 'Mapped strengths to careers; Tolu is curious about software, architecture and data. Homework: ask two adults about their jobs.', DATE_ADD(UTC_TIMESTAMP(3), INTERVAL -14 DAY)),
  ('b41a215b-60ed-50b3-a483-c81bc482e274', 'fa8fcb07-1ff8-51c9-b728-b72ca3b4bff3', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', '2461c84f-ba83-566a-882b-0a9db2d7a100', DATE_ADD(UTC_TIMESTAMP(3), INTERVAL -7 DAY), 60, 'Science, arts or commercial? Stream choices', NULL, 'completed', 'Walked through SS1 streams and the WAEC/JAMB subject combinations for each career. Leaning towards science with Technical Drawing.', DATE_ADD(UTC_TIMESTAMP(3), INTERVAL -7 DAY)),
  ('c44eda99-5020-533e-97bd-0e6f4946a77a', 'fa8fcb07-1ff8-51c9-b728-b72ca3b4bff3', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', '2461c84f-ba83-566a-882b-0a9db2d7a100', DATE_ADD(UTC_TIMESTAMP(3), INTERVAL 5 DAY), 60, 'Training plan check-in and the science fair entry', NULL, 'scheduled', NULL, NULL)
ON DUPLICATE KEY UPDATE status = VALUES(status);

INSERT INTO en_dev_plans (id, subscription_id, learner_id, tutor_user_id, focus_areas, strengths, strengths_note, interests, aspirations, status) VALUES
  ('d7510816-06f0-5460-b775-d859f9269089', 'fa8fcb07-1ff8-51c9-b728-b72ca3b4bff3', '2461c84f-ba83-566a-882b-0a9db2d7a100', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', '["skills", "talent", "career", "course_field", "study_habits"]',
   '{"analytical": 5, "digital": 5, "creative": 4, "practical": 4, "verbal": 3, "people": 3, "leadership": 2, "physical": 3}',
   'Solved all six logic puzzles in the first session and explained the patterns clearly. Built a working Scratch game in a week without help. Sketches are detailed and well planned. Speaks up less in groups, so public speaking is in the training plan.',
   'Coding games, drawing buildings, chess, football with friends', 'Wants to design apps or buildings; would like to study at a university with a strong engineering faculty.', 'active')
ON DUPLICATE KEY UPDATE strengths = VALUES(strengths), focus_areas = VALUES(focus_areas);

INSERT INTO en_dev_plan_items (id, plan_id, kind, area, title, detail, provider, due_on, status, sort_order, created_by) VALUES
  ('11a152da-54db-5333-be38-60c14430981a', 'd7510816-06f0-5460-b775-d859f9269089', 'goal', 'course_field', 'Choose a senior secondary stream with confidence', 'Compare science, arts and commercial streams against strengths and the careers Tolu is curious about; decide with parents before SS1 registration.', '', DATE_ADD(UTC_DATE(), INTERVAL 60 DAY), 'doing', 0, '1533af1b-75e5-5c26-ab50-3e02e777aaf3'),
  ('6a624c56-4f2d-5cfd-ace0-29a2acce35da', 'd7510816-06f0-5460-b775-d859f9269089', 'goal', 'career', 'Shortlist three careers to explore', 'Starting list: software engineer, architect, data analyst. Talk to one professional in each.', '', DATE_ADD(UTC_DATE(), INTERVAL 90 DAY), 'todo', 1, '1533af1b-75e5-5c26-ab50-3e02e777aaf3'),
  ('6d5f15e1-196c-561b-b38e-4543c8b60ab2', 'd7510816-06f0-5460-b775-d859f9269089', 'goal', 'talent', 'Build a small design and coding portfolio', 'Three finished pieces: a game, a poster series and a website for the school club.', '', DATE_ADD(UTC_DATE(), INTERVAL 120 DAY), 'doing', 2, '1533af1b-75e5-5c26-ab50-3e02e777aaf3'),
  ('8b3b88cc-f07a-5418-b268-d16b1ae64297', 'd7510816-06f0-5460-b775-d859f9269089', 'training', 'skills', 'Public speaking: two-minute talk every week', 'Practise at home on Sundays; record and review one thing to improve.', '', NULL, 'doing', 3, '1533af1b-75e5-5c26-ab50-3e02e777aaf3'),
  ('ccf2aced-2b85-5c04-aee4-d0c70a359e35', 'd7510816-06f0-5460-b775-d859f9269089', 'training', 'talent', 'TechKids Game Design course, two modules a month', 'Finish the course before the end of term; share the final game with the mentor.', 'IQSkool TechKids', DATE_ADD(UTC_DATE(), INTERVAL 75 DAY), 'doing', 4, '1533af1b-75e5-5c26-ab50-3e02e777aaf3'),
  ('7b5b1eec-9411-547c-bbd6-d27f9eea780b', 'd7510816-06f0-5460-b775-d859f9269089', 'training', 'study_habits', 'Weekly study timetable with spaced revision', '45-minute focus blocks; review Maths and Basic Science topics on day 1, 3 and 7.', '', NULL, 'done', 5, '1533af1b-75e5-5c26-ab50-3e02e777aaf3'),
  ('e7ef4a51-fd60-5679-8877-4808d0e10c41', 'd7510816-06f0-5460-b775-d859f9269089', 'training', 'academic', 'Strengthen Mathematics ahead of the stream decision', 'Close gaps in algebra and ratio using StudyMate diagnostics and the subject diary.', 'IQSkool StudyMate', DATE_ADD(UTC_DATE(), INTERVAL 45 DAY), 'doing', 6, '1533af1b-75e5-5c26-ab50-3e02e777aaf3'),
  ('915d5700-29c0-5b00-9852-f5ef57343f36', 'd7510816-06f0-5460-b775-d859f9269089', 'opportunity', 'talent', 'School science and technology fair', 'Enter the game project in the junior category.', 'School science club', DATE_ADD(UTC_DATE(), INTERVAL 50 DAY), 'todo', 7, '1533af1b-75e5-5c26-ab50-3e02e777aaf3'),
  ('213f95c0-a2b1-5956-82de-83d2220e7382', 'd7510816-06f0-5460-b775-d859f9269089', 'opportunity', 'academic', 'IQSkool Olympiad — Mathematics round', 'Timed practice from the MindGames Olympiad hub first.', 'IQSkool', DATE_ADD(UTC_DATE(), INTERVAL 40 DAY), 'todo', 8, '1533af1b-75e5-5c26-ab50-3e02e777aaf3'),
  ('51c5508e-34e9-5e9f-b068-6adf1af80c5a', 'd7510816-06f0-5460-b775-d859f9269089', 'opportunity', 'career', 'Career day job-shadowing visit', 'Ask a family friend in architecture for a half-day visit during the holiday.', 'Family network', DATE_ADD(UTC_DATE(), INTERVAL 100 DAY), 'todo', 9, '1533af1b-75e5-5c26-ab50-3e02e777aaf3'),
  ('517e65a8-dc5c-57d4-ba0d-940b2dfdfb02', 'd7510816-06f0-5460-b775-d859f9269089', 'milestone', 'study_habits', 'First month of the study timetable kept', 'Celebrated with a family outing.', '', DATE_ADD(UTC_DATE(), INTERVAL -10 DAY), 'done', 10, '1533af1b-75e5-5c26-ab50-3e02e777aaf3'),
  ('b2d73cb9-270d-5de8-8eb8-85e1a4474cbd', 'd7510816-06f0-5460-b775-d859f9269089', 'milestone', 'course_field', 'Stream decision written up and agreed', 'One page: chosen stream, reasons, subjects and the WAEC/JAMB combination it leads to.', '', DATE_ADD(UTC_DATE(), INTERVAL 70 DAY), 'todo', 11, '1533af1b-75e5-5c26-ab50-3e02e777aaf3'),
  ('b88af0b2-108e-5ecc-9fa8-82481b19a1b7', 'd7510816-06f0-5460-b775-d859f9269089', 'milestone', 'character', 'Lead one club meeting', 'Plan the agenda for the coding club and run it.', 'School coding club', DATE_ADD(UTC_DATE(), INTERVAL 30 DAY), 'todo', 12, '1533af1b-75e5-5c26-ab50-3e02e777aaf3')
ON DUPLICATE KEY UPDATE status = VALUES(status), due_on = VALUES(due_on);
