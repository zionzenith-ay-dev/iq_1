-- IQSkool — Create table cls_assignment_results
--
-- File:    database/migrations/100_create_cls_assignment_results.sql
-- Phase:   1 · Step 1.7 Classroom basics for pilot schools (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- Each learner's best result on an assignment; completed_at is set when they reach the pass mark (80%, as in StudyMate).
-- Table design: docs/DATABASE.md §5.12.

CREATE TABLE IF NOT EXISTS cls_assignment_results (
  assignment_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  org_id CHAR(36) NOT NULL,
  attempts SMALLINT NOT NULL DEFAULT 0,
  best_pct TINYINT UNSIGNED NULL,
  completed_at DATETIME(3) NULL,
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (assignment_id, learner_id),
  KEY ix_ar_learner (learner_id),
  CONSTRAINT fk_ar_assignment FOREIGN KEY (assignment_id) REFERENCES cls_assignments(id) ON DELETE CASCADE,
  CONSTRAINT fk_ar_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
