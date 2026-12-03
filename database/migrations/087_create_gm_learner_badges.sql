-- IQSkool — Create table gm_learner_badges
--
-- File:    database/migrations/087_create_gm_learner_badges.sql
-- Phase:   1 · Step 1.4 Learner home, gamification and notifications (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- Badges a learner has earned, once each.
-- Table design: docs/DATABASE.md §5.12.

CREATE TABLE IF NOT EXISTS gm_learner_badges (
  learner_id CHAR(36) NOT NULL,
  badge_code VARCHAR(40) NOT NULL,
  org_id CHAR(36) NOT NULL,
  awarded_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (learner_id, badge_code),
  CONSTRAINT fk_lb_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_lb_badge FOREIGN KEY (badge_code) REFERENCES gm_badges(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
