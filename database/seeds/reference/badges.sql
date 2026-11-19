-- IQSkool — Badge definitions
--
-- File:    database/seeds/reference/badges.sql
-- Phase:   1 · Step 1.4 Learner home, gamification, notifications (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Idempotent (upserts by code) — safe to re-run. Metrics: includes/gamification_functions.php.

INSERT INTO gm_badges (code, name, description, icon, metric, threshold, sort_order) VALUES ('first-lesson', 'First lesson', 'Read your first lesson.', 'book', 'lessons', 1, 10)
  ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon), metric = VALUES(metric), threshold = VALUES(threshold), sort_order = VALUES(sort_order);
INSERT INTO gm_badges (code, name, description, icon, metric, threshold, sort_order) VALUES ('ten-lessons', 'Keen reader', 'Read 10 lessons.', 'book', 'lessons', 10, 20)
  ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon), metric = VALUES(metric), threshold = VALUES(threshold), sort_order = VALUES(sort_order);
INSERT INTO gm_badges (code, name, description, icon, metric, threshold, sort_order) VALUES ('first-mastery', 'Topic master', 'Master your first topic.', 'star', 'mastered', 1, 30)
  ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon), metric = VALUES(metric), threshold = VALUES(threshold), sort_order = VALUES(sort_order);
INSERT INTO gm_badges (code, name, description, icon, metric, threshold, sort_order) VALUES ('five-mastered', 'Rising star', 'Master 5 topics.', 'star', 'mastered', 5, 40)
  ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon), metric = VALUES(metric), threshold = VALUES(threshold), sort_order = VALUES(sort_order);
INSERT INTO gm_badges (code, name, description, icon, metric, threshold, sort_order) VALUES ('twenty-mastered', 'Subject champion', 'Master 20 topics.', 'trophy', 'mastered', 20, 50)
  ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon), metric = VALUES(metric), threshold = VALUES(threshold), sort_order = VALUES(sort_order);
INSERT INTO gm_badges (code, name, description, icon, metric, threshold, sort_order) VALUES ('placement', 'Know where you stand', 'Take a placement test.', 'target', 'diagnostics', 1, 60)
  ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon), metric = VALUES(metric), threshold = VALUES(threshold), sort_order = VALUES(sort_order);
INSERT INTO gm_badges (code, name, description, icon, metric, threshold, sort_order) VALUES ('reviewer', 'Memory builder', 'Finish 3 review sets.', 'repeat', 'reviews', 3, 70)
  ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon), metric = VALUES(metric), threshold = VALUES(threshold), sort_order = VALUES(sort_order);
INSERT INTO gm_badges (code, name, description, icon, metric, threshold, sort_order) VALUES ('first-module', 'First code', 'Pass your first TechKids module.', 'code', 'modules', 1, 80)
  ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon), metric = VALUES(metric), threshold = VALUES(threshold), sort_order = VALUES(sort_order);
INSERT INTO gm_badges (code, name, description, icon, metric, threshold, sort_order) VALUES ('course-complete', 'Course finisher', 'Finish a TechKids course.', 'trophy', 'courses', 1, 90)
  ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon), metric = VALUES(metric), threshold = VALUES(threshold), sort_order = VALUES(sort_order);
INSERT INTO gm_badges (code, name, description, icon, metric, threshold, sort_order) VALUES ('streak-3', 'On a roll', 'Learn 3 days in a row.', 'activity', 'streak', 3, 100)
  ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon), metric = VALUES(metric), threshold = VALUES(threshold), sort_order = VALUES(sort_order);
INSERT INTO gm_badges (code, name, description, icon, metric, threshold, sort_order) VALUES ('streak-7', 'Week warrior', 'Learn 7 days in a row.', 'activity', 'streak', 7, 110)
  ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon), metric = VALUES(metric), threshold = VALUES(threshold), sort_order = VALUES(sort_order);
INSERT INTO gm_badges (code, name, description, icon, metric, threshold, sort_order) VALUES ('xp-500', '500 XP', 'Earn 500 XP.', 'sparkle', 'xp', 500, 120)
  ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon), metric = VALUES(metric), threshold = VALUES(threshold), sort_order = VALUES(sort_order);
INSERT INTO gm_badges (code, name, description, icon, metric, threshold, sort_order) VALUES ('xp-2000', '2,000 XP', 'Earn 2,000 XP.', 'sparkle', 'xp', 2000, 130)
  ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon), metric = VALUES(metric), threshold = VALUES(threshold), sort_order = VALUES(sort_order);
INSERT INTO gm_badges (code, name, description, icon, metric, threshold, sort_order) VALUES ('assignment-done', 'Homework hero', 'Finish a class assignment.', 'check', 'assignments', 1, 140)
  ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), icon = VALUES(icon), metric = VALUES(metric), threshold = VALUES(threshold), sort_order = VALUES(sort_order);
