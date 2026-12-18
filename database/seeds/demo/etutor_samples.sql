-- IQSkool — DEMO eTutor: a registration link and an open direct eTutoring class (local and staging only; never production)
--
-- File:    database/seeds/demo/etutor_samples.sql
-- Step:    2.4 (docs/a0_dev.md, docs/CLIENT_REQUIREMENTS.md FR-EN-15–17)
--
-- Emeka (teacher@demo) shares the link /etutor/join?code=DEMETUTRKS, which points families to his open class "JSS
-- Maths clinic" (a junior high class cohort: 4 live lessons a month at the IQSkool price, ₦15,000 a month). A second link suggests the Pro plan. The room link is a
-- placeholder. Emeka has completed Safeguarding Essentials, which a class needs before it can open (SG-12). Families,
-- places and lessons are made by trying the link (see scripts/auth-smoke.php §33).

INSERT INTO en_cpd_enrollments (educator_id, course_id, progress_pct, completed_modules, status, completed_at) VALUES ('e2d8dde3-a2ed-57a7-94f3-9147679df535', 'ac326139-7770-51a0-bac5-42c244b3da49', 100, '{"0": {"score": 3, "at": "2026-11-10 10:00:00"}, "1": {"score": 3, "at": "2026-11-10 10:00:00"}, "2": {"score": 3, "at": "2026-11-10 10:00:00"}, "3": {"score": 3, "at": "2026-11-10 10:00:00"}}', 'completed', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 20 DAY))
  ON DUPLICATE KEY UPDATE status = 'completed', progress_pct = 100;

INSERT INTO en_etutor_offers (id, educator_user_id, title, subject, level_code, class_kind, price_band, description, lessons_per_month, lesson_minutes, monthly_price_minor, max_students, room_url, status) VALUES ('6a1f7c52-9b0d-5e8a-8c43-2d5e91b07f61', 'e2d8dde3-a2ed-57a7-94f3-9147679df535', 'JSS Maths clinic', 'Mathematics', 'middle-school', 'cohort', 'jr-high', 'Four live lessons a month on the topics your child finds hardest, with homework after each lesson.', 4, 60, 1500000, 14, 'https://meet.example.org/iqskool-demo-maths', 'open')
  ON DUPLICATE KEY UPDATE status = 'open', title = VALUES(title), class_kind = VALUES(class_kind), price_band = VALUES(price_band), monthly_price_minor = VALUES(monthly_price_minor), max_students = VALUES(max_students);
INSERT INTO en_etutor_links (id, educator_user_id, code, label, offer_id) VALUES ('0c9e4a1d-3f72-5b68-9a15-7e2c4d8b6f03', 'e2d8dde3-a2ed-57a7-94f3-9147679df535', 'DEMETUTRKS', 'JSS 2 parents WhatsApp group', '6a1f7c52-9b0d-5e8a-8c43-2d5e91b07f61')
  ON DUPLICATE KEY UPDATE active = 1, expires_at = NULL;
INSERT INTO en_etutor_links (id, educator_user_id, code, label, plan_code) VALUES ('5d27b8e0-6c41-5f93-b2a8-1e9f0c3d7a54', 'e2d8dde3-a2ed-57a7-94f3-9147679df535', 'DEMPRQPLAN', 'Holiday learners (Pro plan)', 'plan.pro')
  ON DUPLICATE KEY UPDATE active = 1, expires_at = NULL;
