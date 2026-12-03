-- IQSkool — Create table en_report_comments
--
-- File:    database/migrations/122_create_en_report_comments.sql
-- Phase:   2 · Step 2.4 EdNet v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Report-card comments per learner, class and term: a draft (written by the teacher or assembled from the learner's
-- progress), the final text the teacher approves, and whether a tool helped. Only approved comments leave the page.

CREATE TABLE IF NOT EXISTS en_report_comments (
id CHAR(36) NOT NULL PRIMARY KEY,
  educator_id CHAR(36) NOT NULL,
  org_id CHAR(36) NOT NULL,
  class_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  term VARCHAR(12) NOT NULL,
  draft TEXT NULL,
  final_text TEXT NULL,
  ai_assisted TINYINT(1) NOT NULL DEFAULT 0,
  approved_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_rc (class_id, learner_id, term),
  KEY ix_rc_educator (educator_id, term),
  CONSTRAINT fk_rc_class FOREIGN KEY (class_id) REFERENCES cls_classes (id) ON DELETE CASCADE,
  CONSTRAINT fk_rc_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
