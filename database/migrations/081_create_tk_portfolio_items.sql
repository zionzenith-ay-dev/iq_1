-- IQSkool — Create table tk_portfolio_items
--
-- File:    database/migrations/081_create_tk_portfolio_items.sql
-- Phase:   1 · Step 1.3 TechKids (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- Work a learner chose to show in their portfolio: a finished project or a course they completed, with a short note.
-- Table design: docs/DATABASE.md §5.7.

CREATE TABLE IF NOT EXISTS tk_portfolio_items (
  id CHAR(36) NOT NULL PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  kind VARCHAR(10) NOT NULL CHECK (kind IN ('project','course')),
  ref VARCHAR(80) NOT NULL,
  title VARCHAR(160) NOT NULL,
  note VARCHAR(500) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_tkpi (learner_id, kind, ref),
  CONSTRAINT fk_tkpi_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
