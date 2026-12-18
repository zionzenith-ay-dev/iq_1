-- IQSkool — Create table gm_badges
--
-- File:    database/migrations/086_create_gm_badges.sql
-- Phase:   1 · Step 1.4 Learner home, gamification and notifications (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- Badge definitions (reference seed database/seeds/reference/badges.sql): what a learner must reach (metric >= threshold).
-- Metrics: lessons, mastered, reviews, diagnostics, modules, courses, streak, xp, assignments.
-- Table design: docs/DATABASE.md §5.12.

CREATE TABLE IF NOT EXISTS gm_badges (
  code VARCHAR(40) NOT NULL PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  description VARCHAR(200) NOT NULL,
  icon VARCHAR(20) NOT NULL DEFAULT 'star',
  metric VARCHAR(20) NOT NULL CHECK (metric IN ('lessons','mastered','reviews','diagnostics','modules','courses','streak','xp','assignments')),
  threshold INT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  active BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
