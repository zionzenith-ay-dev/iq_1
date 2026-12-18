-- IQSkool — DEMO live tutoring (local and staging only; never production)
--
-- File:    database/seeds/demo/tutoring_samples.sql
-- Step:    4.x Tutor marketplace (tutor dashboard)
--
-- parent@demo has an active 3-month BECE Mathematics booking for Tolu with tutor@demo (started 30 days ago).
-- Sessions: three completed (two rated 5 and 4 by the parent, one waiting for a rating), one cancelled, and three
-- upcoming (tomorrow, in 3 days and in 7 days at 4 p.m. Lagos time). Dates are relative to the seed run. Safe to re-run.

INSERT INTO en_bookings (id, tutor_user_id, learner_id, guardian_user_id, org_id, exam_code, subject, tenure_months, sessions_per_week, monthly_rate_minor, total_minor, platform_fee_bps, starts_on, ends_on, status, notes)
VALUES ('6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a01', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', '2461c84f-ba83-566a-882b-0a9db2d7a100', '437c8f49-c842-52a4-99f5-164e492c5b74', 'd6d47202-a3ea-5505-a4b7-2cfa6fe3607d',
        'bece', 'Mathematics', 3, 2, 2500000, 7500000, 1500, DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY), DATE_ADD(CURRENT_DATE, INTERVAL 60 DAY), 'active', 'Demo booking: algebra and word problems before BECE.')
ON DUPLICATE KEY UPDATE status = 'active', starts_on = VALUES(starts_on), ends_on = VALUES(ends_on);

DELETE FROM en_tutor_sessions WHERE booking_id = '6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a01';

-- 15:00 UTC = 4 p.m. in Lagos.
INSERT INTO en_tutor_sessions (id, booking_id, tutor_user_id, learner_id, starts_at, minutes, topic, meeting_link, status, tutor_notes, homework, rating, review, rated_by, rated_at, completed_at, cancelled_by, cancel_reason) VALUES
  ('6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a11', '6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a01', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', '2461c84f-ba83-566a-882b-0a9db2d7a100', TIMESTAMP(DATE_SUB(CURRENT_DATE, INTERVAL 21 DAY), '15:00:00'), 60, 'Number bases and LCM/HCF', NULL, 'completed',
   'Tolu converts between base 2 and base 10 confidently. HCF by prime factors needed two more examples; now solid.', 'StudyMate: Whole numbers and number bases practice (aim for 100%).', 5, 'Very clear and patient. Tolu looks forward to every session.', '437c8f49-c842-52a4-99f5-164e492c5b74', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 20 DAY), TIMESTAMP(DATE_SUB(CURRENT_DATE, INTERVAL 21 DAY), '16:00:00'), NULL, NULL),
  ('6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a12', '6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a01', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', '2461c84f-ba83-566a-882b-0a9db2d7a100', TIMESTAMP(DATE_SUB(CURRENT_DATE, INTERVAL 14 DAY), '15:00:00'), 60, 'Percentages, discounts and VAT', NULL, 'completed',
   'Good progress on percentage change. Mixed up profit % on cost vs selling price once; we practised five BECE questions.', 'Two past questions on simple interest from the BECE 2023 paper.', 4, 'Helpful notes after the session.', '437c8f49-c842-52a4-99f5-164e492c5b74', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 13 DAY), TIMESTAMP(DATE_SUB(CURRENT_DATE, INTERVAL 14 DAY), '16:00:00'), NULL, NULL),
  ('6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a13', '6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a01', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', '2461c84f-ba83-566a-882b-0a9db2d7a100', TIMESTAMP(DATE_SUB(CURRENT_DATE, INTERVAL 10 DAY), '15:00:00'), 45, 'Ratio and sharing', NULL, 'cancelled',
   NULL, NULL, NULL, NULL, NULL, NULL, NULL, '437c8f49-c842-52a4-99f5-164e492c5b74', 'School inter-house sports'),
  ('6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a14', '6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a01', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', '2461c84f-ba83-566a-882b-0a9db2d7a100', TIMESTAMP(DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY), '15:00:00'), 60, 'Ratio, proportion and speed', NULL, 'completed',
   'Unitary method is now automatic. Speed–distance–time triangle helped. Next: algebraic expressions and expanding brackets.', 'StudyMate: Algebraic expressions lesson and practice.', NULL, NULL, NULL, NULL, TIMESTAMP(DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY), '16:00:00'), NULL, NULL),
  ('6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a15', '6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a01', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', '2461c84f-ba83-566a-882b-0a9db2d7a100', TIMESTAMP(DATE_ADD(CURRENT_DATE, INTERVAL 1 DAY), '15:00:00'), 60, 'Algebraic expressions: like terms and brackets', 'https://meet.iqskool.com/iqskool-demo-tolu', 'scheduled',
   NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
  ('6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a16', '6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a01', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', '2461c84f-ba83-566a-882b-0a9db2d7a100', TIMESTAMP(DATE_ADD(CURRENT_DATE, INTERVAL 3 DAY), '15:00:00'), 60, 'Linear equations and word problems', 'https://meet.iqskool.com/iqskool-demo-tolu', 'scheduled',
   NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
  ('6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a17', '6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a01', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', '2461c84f-ba83-566a-882b-0a9db2d7a100', TIMESTAMP(DATE_ADD(CURRENT_DATE, INTERVAL 7 DAY), '15:00:00'), 90, 'BECE mock paper review', 'https://meet.iqskool.com/iqskool-demo-tolu', 'scheduled',
   NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);
