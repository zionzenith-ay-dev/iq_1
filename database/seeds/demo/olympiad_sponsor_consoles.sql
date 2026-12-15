-- IQSkool demo — staff consoles (PL-071): the Olympiad season the demo contests belong to, a sample sponsor with funded
-- seats in the demo school and club and prizes on demo contests, two EdNet posts held for moderation, and one AI study
-- helper conversation with a safety event and feedback. Sample data for the demo only; names are clearly fictional.

INSERT INTO ol_seasons (id, code, name, starts_on, ends_on, status) VALUES
  ('2be489f7-0ae6-541c-a396-8fdd90466f18', '2026-27', 'IQSkool Olympiad 2026/27 (demo)', '2026-09-01', '2027-07-31', 'open')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO ol_sponsors (id, name, website, tier, season_id, contest_id, approved_at) VALUES
  ('04fe4fe2-c042-55c3-a8c5-e7bd337fdaa5', 'Sample Learning Foundation (demo)', NULL, 'gold', '2be489f7-0ae6-541c-a396-8fdd90466f18', NULL, DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 60 DAY))
ON DUPLICATE KEY UPDATE name = VALUES(name);
INSERT INTO ol_sponsor_members (sponsor_id, user_id, role) VALUES ('04fe4fe2-c042-55c3-a8c5-e7bd337fdaa5', '9585e822-1e54-5d3d-a51b-67c9c8b96a80', 'manager') ON DUPLICATE KEY UPDATE role = 'manager';

INSERT INTO ol_sponsor_seats (id, sponsor_id, org_id, plan_code, seats, seats_used, starts_on, ends_on, note) VALUES
  ('218a7c2b-e8e1-5340-8c9b-229704afa93f', '04fe4fe2-c042-55c3-a8c5-e7bd337fdaa5', '9018cd13-4567-5ccd-aefe-ab505e34eea2', 'plan.pro', 40, 26, '2026-09-01', '2027-07-31', 'JSS1 and JSS2 Mathematics and Basic Science'),
  ('5c810764-26cf-5ff5-a8a1-c4091c457fff', '04fe4fe2-c042-55c3-a8c5-e7bd337fdaa5', '40d792be-619a-5e6a-a5d6-8daec5198ca5', 'plan.pro', 15, 9, '2026-10-01', '2027-03-31', 'After-school coding and chess club')
ON DUPLICATE KEY UPDATE seats = VALUES(seats), seats_used = VALUES(seats_used);

INSERT INTO ol_prizes (id, sponsor_id, contest_id, place_label, description, value_minor, status, winner_public_name) VALUES
  ('c7622e6e-b793-56b8-a1b5-dc827d8e72de', '04fe4fe2-c042-55c3-a8c5-e7bd337fdaa5', 'a4ee9c1e-e3f7-5309-a1ac-85f4e76588d8', '1st place', 'Scientific calculator and a book voucher', 2500000, 'delivered', 'Sample winner A.'),
  ('1c4989dc-fa7a-5452-af4e-8bb6af4b35c4', '04fe4fe2-c042-55c3-a8c5-e7bd337fdaa5', 'a4ee9c1e-e3f7-5309-a1ac-85f4e76588d8', '2nd place', 'Book voucher', 1500000, 'awarded', 'Sample winner B.'),
  ('678dbe32-5252-5507-a58e-7fcbebb9796d', '04fe4fe2-c042-55c3-a8c5-e7bd337fdaa5', 'b12c2c64-68f5-54d7-a615-a436caa87b74', '1st place', 'Tablet for learning', 15000000, 'offered', NULL),
  ('a533e235-038d-53a7-b7be-1b2672bea6d2', '04fe4fe2-c042-55c3-a8c5-e7bd337fdaa5', 'b12c2c64-68f5-54d7-a615-a436caa87b74', 'Top school', 'Science kit for the school lab', 10000000, 'offered', NULL),
  ('5f4d1c37-9f45-55b5-ac59-272ba0fadf7e', '04fe4fe2-c042-55c3-a8c5-e7bd337fdaa5', '170c0071-1c9c-5ac2-8bde-37df9b181fdc', 'Top 10 qualifiers', 'Free place at the national final camp', 5000000, 'offered', NULL)
ON DUPLICATE KEY UPDATE status = VALUES(status);

-- Two educator posts held by the filters (EdNet is for educators; learners cannot post).
INSERT INTO en_posts (id, community_id, author_id, parent_id, body, moderation) VALUES
  ('4411ff11-91ba-53af-ae2f-8fbc7f1ffcbc', 'a19082d9-64db-5263-88cf-1658fbdf9d7b', 'e2d8dde3-a2ed-57a7-94f3-9147679df535', NULL, 'Sharing the free block-coding worksheets I made for JSS1 — download them from my site example-worksheets.test and tell me what you think.', 'pending'),
  ('9413514a-cda7-5d98-8606-618bae974b81', '8a2af074-ae04-5b7c-a2e8-1f2e1f4cb5a9', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', NULL, 'Running a WAEC Mathematics revision group this Saturday. Message me on 0800 000 0000 to join.', 'pending')
ON DUPLICATE KEY UPDATE moderation = 'pending';
INSERT INTO sg_moderation_queue (id, content_type, content_id, reason, classifier_score, status) VALUES
  ('bc971e96-2953-5e4b-a55f-3a0985bf0026', 'ednet_post', '4411ff11-91ba-53af-ae2f-8fbc7f1ffcbc', 'contains_link', 0.62, 'pending'),
  ('49238501-abf2-5ac0-bb28-3724ff1d8e6c', 'ednet_post', '9413514a-cda7-5d98-8606-618bae974b81', 'personal_details', 0.91, 'pending')
ON DUPLICATE KEY UPDATE status = 'pending';

-- One study-helper conversation (pseudonymous; the phone number was removed before storage) with its safety event and feedback.
INSERT INTO ai_conversations (id, org_id, subject_pseudo_id, feature, context_ref, model_deployment) VALUES
  ('8715eaf7-2ce0-5574-841f-fbb89a2fba92', 'd6d47202-a3ea-5505-a4b7-2cfa6fe3607d', '4bd3a877-75d9-5707-84ab-b8f974c99054', 'tutor', '{"level":"middle-school","subject":"mathematics","topic":"ratio-proportion-and-rates"}', 'guided-hints')
ON DUPLICATE KEY UPDATE feature = VALUES(feature);
INSERT INTO ai_messages (id, conversation_id, role, body, created_at) VALUES
  ('8835d27f-1735-540f-8857-9692e94c9ed9', '8715eaf7-2ce0-5574-841f-fbb89a2fba92', 'learner', 'Can you check my ratio answer? Call me on [phone removed] if it is wrong.', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 2 DAY)),
  ('741cdbf8-f45f-5f85-a558-2cd5ed877009', '8715eaf7-2ce0-5574-841f-fbb89a2fba92', 'helper', 'I can’t take phone calls, and it’s safest not to share your number. Let’s check it here: share 20 in the ratio 3:2. Add the parts first — how many parts are there?', DATE_ADD(DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 2 DAY), INTERVAL 2 SECOND))
ON DUPLICATE KEY UPDATE body = VALUES(body);
INSERT INTO ai_safety_events (id, conversation_id, stage, category, action, created_at) VALUES
  ('6e1a1c29-547e-5b47-8ef5-385d5a879fb9', '8715eaf7-2ce0-5574-841f-fbb89a2fba92', 'input', 'personal_details', 'rewritten', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 2 DAY))
ON DUPLICATE KEY UPDATE action = VALUES(action);
INSERT INTO ai_feedback (id, message_id, conversation_id, rated_by, rating, reason) VALUES
  ('417df41f-8389-515c-b884-a1c39d4cb4c4', '741cdbf8-f45f-5f85-a558-2cd5ed877009', '8715eaf7-2ce0-5574-841f-fbb89a2fba92', '437c8f49-c842-52a4-99f5-164e492c5b74', 1, 'helpful')
ON DUPLICATE KEY UPDATE rating = VALUES(rating);
