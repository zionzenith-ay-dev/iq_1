-- IQSkool demo — specialist programmes for the EdNet page (PL-074). Short card summaries on the three existing
-- programmes and three more by tutor@demo (the only approved demo mentor), so "Book a specialist or eTutor" fills two
-- rows of three cards. Sample data for the demo only; real programmes are added by approved mentors at
-- /tutor/mentoring and ordered or paused by an admin at /admin/mentors. Loaded after tutoring_samples_growth_plan.sql.

UPDATE en_mentor_offers SET summary = 'Rebuild number sense with visual methods and short wins, with a note for parents after every session.', sort_order = 10
 WHERE id = '0ba1041c-91ae-512d-a76d-ec7370342570';
UPDATE en_mentor_offers SET summary = 'Problem-solving, proof writing and timed contest practice for the Olympiad and national competitions.', sort_order = 20
 WHERE id = 'f30738c6-eec0-5f93-ab4a-b36eb45f9901';
UPDATE en_mentor_offers SET summary = 'Find strengths, explore careers and choose a senior secondary stream and WAEC/JAMB subjects.', sort_order = 30
 WHERE id = '7fbc87b9-8114-5b7f-b28a-22100f0d76c5';

INSERT INTO en_mentor_offers (id, tutor_user_id, title, summary, audience, subject, areas, description, hourly_rate_minor, session_minutes, max_mentees, status, sort_order) VALUES
  ('22bf32b7-6fb4-5100-9aa2-a6d36774c27b', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', 'WAEC and NECO maths intensive', 'Past-paper drills, timing and exam technique in the final term before WAEC or NECO.',
   'exam_intensive', 'Mathematics', '["academic", "study_habits"]',
   'For SS3 learners in the last term before WAEC or NECO: a diagnostic paper, a topic plan for the weakest areas, timed past-paper practice each week and exam technique for Paper 1 and Paper 2. Parents get a short score report every fortnight.',
   1600000, 60, 5, 'open', 40),
  ('ace24e7c-e815-57af-bc5e-67f321c0ddcd', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', 'Study habits and focus coaching', 'A weekly routine, note-taking and revision methods for learners who struggle to stay on task.',
   'study_skills', NULL, '["study_habits", "skills", "wellbeing"]',
   'For learners aged 10 to 16 who find it hard to start, focus or revise: we build a weekly study routine together, practise note-taking and active recall, and set small goals the child tracks in StudyMate. Suitable for learners with attention difficulties.',
   1200000, 45, 6, 'open', 50),
  ('fb25829e-3042-5f66-b6b1-0e3f231d6e2f', '1533af1b-75e5-5c26-ab50-3e02e777aaf3', 'Reading recovery for struggling readers', 'Phonics, fluency and comprehension one to one, for learners reading below their class level.',
   'special_needs', 'English', '["academic", "study_habits", "wellbeing"]',
   'For learners aged 6 to 11 reading below their class level, including learners with dyslexia: a reading check, systematic phonics, fluency practice with matched books from the Library and comprehension questions. A home reading plan after every session.',
   1400000, 45, 4, 'open', 60)
ON DUPLICATE KEY UPDATE summary = VALUES(summary), areas = VALUES(areas), status = 'open', sort_order = VALUES(sort_order);
