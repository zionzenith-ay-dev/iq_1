-- IQSkool — Create table mkt_testimonials (with the sample testimonials)
--
-- File:    database/migrations/248_create_mkt_testimonials.sql
-- Phase:   0 · Step 0.6 Public website (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-15. Never edit after it has been applied; add a new migration instead.
--
-- Testimonials from parents and students shown on public pages (first on /ednet). Admins manage them at
-- /admin/testimonials (PL-070). Honesty policy: before launch every row is a sample (is_sample = 1) and the page labels
-- it "Sample". A real testimonial (is_sample = 0) needs the person's consent, recorded in consent_at. Rows are never
-- deleted; 'archived' hides one. sort_order puts the cards in order within their audience (lowest first).
-- The six samples below use fixed ids so re-running this file adds nothing twice.

CREATE TABLE IF NOT EXISTS mkt_testimonials (
  id CHAR(36) PRIMARY KEY,
  page VARCHAR(30) NOT NULL DEFAULT 'ednet',
  audience VARCHAR(10) NOT NULL CHECK (audience IN ('parents','students')),
  quote VARCHAR(400) NOT NULL,
  who VARCHAR(80) NOT NULL,
  place VARCHAR(60) NOT NULL DEFAULT '',
  is_sample TINYINT(1) NOT NULL DEFAULT 1,
  consent_at DATETIME(3) NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  status VARCHAR(10) NOT NULL DEFAULT 'active' CHECK (status IN ('active','archived')),
  created_by CHAR(36) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_mts_page (page, status, audience, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO mkt_testimonials (id, page, audience, quote, who, place, is_sample, sort_order) VALUES
('6a1d0c4e-2b7f-5c31-8e90-1f4a7b2c3d01', 'ednet', 'parents', 'I finally see what my son practised each week, not just his test score. The weekly report tells me where to help.', 'Parent of a JSS 2 learner', 'Lagos', 1, 10),
('6a1d0c4e-2b7f-5c31-8e90-1f4a7b2c3d02', 'ednet', 'parents', 'Approving everything before my daughter joins a class gives me peace of mind. There are no adverts and no shopping links for her.', 'Parent of a Primary 5 learner', 'Abuja', 1, 20),
('6a1d0c4e-2b7f-5c31-8e90-1f4a7b2c3d03', 'ednet', 'parents', 'One plan covers both of my children, and each of them gets their own roadmap.', 'Parent of two learners', 'Ibadan', 1, 30),
('6a1d0c4e-2b7f-5c31-8e90-1f4a7b2c3d04', 'ednet', 'students', 'The mocks feel like the real CBT. After each one I know which topics to fix first.', 'SS 3 student preparing for WAEC', 'Port Harcourt', 1, 10),
('6a1d0c4e-2b7f-5c31-8e90-1f4a7b2c3d05', 'ednet', 'students', 'I built my first game in Scratch and showed it to my class. Now I am starting Python.', 'Primary 6 TechKids learner', 'Enugu', 1, 20),
('6a1d0c4e-2b7f-5c31-8e90-1f4a7b2c3d06', 'ednet', 'students', 'Daily puzzles and chess with friends make revision feel like a game.', 'JSS 3 MindGames player', 'Kano', 1, 30);
