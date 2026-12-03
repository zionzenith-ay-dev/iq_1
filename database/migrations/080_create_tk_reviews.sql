-- IQSkool — Create table tk_reviews
--
-- File:    database/migrations/080_create_tk_reviews.sql
-- Phase:   1 · Step 1.3 TechKids (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- A teacher's or tutor's review of a submission: rubric scores, kind written feedback and whether it is visible to the
-- learner (reviews of under-13s are visible to their parent too).

CREATE TABLE IF NOT EXISTS tk_reviews (
id CHAR(36) NOT NULL PRIMARY KEY,
  submission_id CHAR(36) NOT NULL,
  reviewer_user_id CHAR(36) NOT NULL,
  rubric JSON NULL,
  score TINYINT UNSIGNED NULL,
  feedback VARCHAR(2000) NOT NULL,
  visible TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_trev_submission (submission_id),
  CONSTRAINT fk_trev_submission FOREIGN KEY (submission_id) REFERENCES tk_submissions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
