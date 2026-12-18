-- IQSkool — DEMO tutoring escrow and mentoring (local and staging only; never production)
--
-- File:    database/seeds/demo/tutoring_samples_escrow.sql   (runs after tutoring_samples.sql: same booking and sessions)
-- Step:    4.x Escrow and mentoring (docs/billing.md §9e–9f, docs/demo-accounts.md)
--
-- The demo BECE booking (parent@demo → tutor@demo for Tolu, ₦75,000 for 3 months, 2 sessions a week = 26 sessions)
-- is held in escrow: two completed sessions are released (pending payouts), the third is waiting for the family's
-- dispute window (releases tomorrow, so parent@demo can try "Raise a problem"). tutor@demo is an approved mentor with
-- two open mentoring programmes, so parent@demo can buy mentoring hours at /parent/mentoring. Safe to re-run.

INSERT INTO bil_invoices (id, org_id, buyer_user_id, number, status, currency, subtotal_minor, total_minor, checkout_ref, issued_at, paid_at)
VALUES ('c0461227-7c94-58bb-8560-4a3badd05017', 'd6d47202-a3ea-5505-a4b7-2cfa6fe3607d', '437c8f49-c842-52a4-99f5-164e492c5b74', 'IQS-DEMO-000010', 'paid', 'NGN', 7500000, 7500000, 'iqs_demo_tolu_tutoring', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 30 DAY), DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 30 DAY))
ON DUPLICATE KEY UPDATE status = 'paid';
INSERT INTO bil_invoice_lines (id, invoice_id, description, item_type, item_ref, learner_id, term_months, quantity, unit_amount_minor, amount_minor, fulfilled_at)
VALUES ('4754d51e-4487-5703-a8b3-36faa32a124a', 'c0461227-7c94-58bb-8560-4a3badd05017', 'Live tutoring with Amina Tutor — BECE, 3 months — Tolu', 'tutoring', '6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a01', '2461c84f-ba83-566a-882b-0a9db2d7a100', 3, 1, 7500000, 7500000, DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 30 DAY))
ON DUPLICATE KEY UPDATE amount_minor = VALUES(amount_minor);
INSERT INTO bil_payments (id, org_id, invoice_id, provider, provider_ref, method, amount_minor, currency, status)
VALUES ('e0669a13-f715-5025-ba7b-9fea12b703b4', 'd6d47202-a3ea-5505-a4b7-2cfa6fe3607d', 'c0461227-7c94-58bb-8560-4a3badd05017', 'paystack', 'iqs_demo_tolu_tutoring', 'card', 7500000, 'NGN', 'succeeded') ON DUPLICATE KEY UPDATE status = 'succeeded';
UPDATE en_bookings SET invoice_id = 'c0461227-7c94-58bb-8560-4a3badd05017' WHERE id = '6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a01';

DELETE FROM en_payouts WHERE source_type = 'escrow' AND source_id IN (SELECT id FROM bil_escrow_entries WHERE hold_id = 'b5b1c18f-8937-5bdd-8421-e8c6dea4024b');
DELETE FROM bil_escrow_entries WHERE hold_id = 'b5b1c18f-8937-5bdd-8421-e8c6dea4024b';
INSERT INTO bil_escrow_holds (id, source_type, source_id, invoice_id, tutor_user_id, payer_user_id, learner_id, org_id, currency, total_minor, fee_bps, unit, units_total, units_released, units_refunded, released_minor, fee_minor, refunded_minor, status, closes_on)
VALUES ('b5b1c18f-8937-5bdd-8421-e8c6dea4024b', 'booking', '6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a01', 'c0461227-7c94-58bb-8560-4a3badd05017', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', '437c8f49-c842-52a4-99f5-164e492c5b74', '2461c84f-ba83-566a-882b-0a9db2d7a100', 'd6d47202-a3ea-5505-a4b7-2cfa6fe3607d', 'NGN', 7500000, 1500, 'session', 26, 3, 0, 490385, 86538, 0, 'holding', DATE_ADD(CURRENT_DATE, INTERVAL 67 DAY))
ON DUPLICATE KEY UPDATE units_released = 3, units_refunded = 0, released_minor = 490385, fee_minor = 86538, refunded_minor = 0, status = 'holding', closes_on = VALUES(closes_on);
INSERT INTO bil_escrow_entries (id, hold_id, kind, ref_type, ref_id, units, gross_minor, tutor_minor, fee_minor, status, release_after, payout_id, done_at) VALUES
  ('46e586d5-eb5b-5386-9138-0c6688b24eaf', 'b5b1c18f-8937-5bdd-8421-e8c6dea4024b', 'release', 'tutor_session', '6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a11', 1, 288461, 245192, 43269, 'released', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 20 DAY), 'e621c906-25eb-57d6-b93c-2e01bae8078f', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 20 DAY)),
  ('4892d116-cf56-51bc-9611-6ff957388b3b', 'b5b1c18f-8937-5bdd-8421-e8c6dea4024b', 'release', 'tutor_session', '6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a12', 1, 288462, 245193, 43269, 'released', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 13 DAY), '47ca133e-be13-58c0-a910-f2e96b97e487', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 13 DAY)),
  ('00daa47d-80a1-57af-bc38-f9902d116cee', 'b5b1c18f-8937-5bdd-8421-e8c6dea4024b', 'release', 'tutor_session', '6c0f6c55-1e5a-5d5e-9a39-5c1d7f0b2a14', 1, 288461, 245192, 43269, 'waiting', DATE_ADD(UTC_TIMESTAMP(3), INTERVAL 1 DAY), NULL, NULL);
INSERT INTO en_payouts (id, tutor_user_id, source_type, source_id, period, amount_minor, status) VALUES
  ('e621c906-25eb-57d6-b93c-2e01bae8078f', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', 'escrow', '46e586d5-eb5b-5386-9138-0c6688b24eaf', DATE_FORMAT(DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 20 DAY), '%Y-%m'), 245192, 'pending'),
  ('47ca133e-be13-58c0-a910-f2e96b97e487', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', 'escrow', '4892d116-cf56-51bc-9611-6ff957388b3b', DATE_FORMAT(DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 13 DAY), '%Y-%m'), 245193, 'pending');

-- tutor@demo (Platinum) is an approved mentor.
INSERT INTO en_mentors (user_id, status, specialisms, statement, tier_at_review, reviewed_by, reviewed_at, review_note)
VALUES ('1533af1b-75e5-5c26-ab50-3e02e777aaf3', 'approved', '["special_needs", "gifted", "exam_intensive"]',
        'Twelve years teaching Mathematics in Lagos, including six years supporting learners with dyscalculia and ADHD (SEN certificate, 2021). I also coach Olympiad squads: four national finalists since 2022.',
        'platinum', '4186c326-04e9-5dd9-a0a2-d18feb627554', DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 20 DAY), 'Strong SEN and Olympiad record.')
ON DUPLICATE KEY UPDATE status = 'approved', reviewed_by = VALUES(reviewed_by);
INSERT INTO en_mentor_offers (id, tutor_user_id, title, audience, subject, description, hourly_rate_minor, session_minutes, max_mentees, status) VALUES
  ('0ba1041c-91ae-512d-a76d-ec7370342570', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', 'Maths confidence for learners with dyscalculia', 'special_needs', 'Mathematics',
   'Calm one-to-one sessions that rebuild number sense with concrete materials, visual methods and short wins. A written note after every session and a monthly progress summary for parents.', 1500000, 60, 4, 'open'),
  ('f30738c6-eec0-5f93-ab4a-b36eb45f9901', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', 'Olympiad and gifted maths mentoring', 'gifted', 'Mathematics',
   'For strong mathematicians aiming at the IQSkool Olympiad and national competitions: problem-solving strategies, proof writing and timed contest practice, with a stretch plan between sessions.', 2000000, 90, 3, 'open')
ON DUPLICATE KEY UPDATE status = 'open', hourly_rate_minor = VALUES(hourly_rate_minor);
