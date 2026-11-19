-- IQSkool — Demo class assignments (one per demo class)
--
-- File:    database/seeds/demo/school_two_classes_assignments.sql   (runs after school_two_classes.sql)
-- Step:    1.7 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Idempotent (fixed UUIDs, upserts). Local and staging only.

INSERT INTO cls_assignments (id, org_id, class_id, module, ref, title, note, due_at, created_by) VALUES ('40873e17-9ee4-51f4-8323-af8e7c5d0760', '9018cd13-4567-5ccd-aefe-ab505e34eea2', 'f5bf613f-35fd-550c-ad9c-b08d9f5f6c5c', 'studymate', 'elementary/mathematics/addition-and-subtraction', 'Elementary · Mathematics · Addition and subtraction', 'Practise until you get 80% or more.', DATE_ADD(UTC_DATE(), INTERVAL 14 DAY), 'e2d8dde3-a2ed-57a7-94f3-9147679df535')
  ON DUPLICATE KEY UPDATE ref = VALUES(ref), title = VALUES(title), note = VALUES(note), status = 'open';
INSERT INTO cls_assignments (id, org_id, class_id, module, ref, title, note, due_at, created_by) VALUES ('489ae659-cae7-5ee2-bbc2-b6435109ae06', '9018cd13-4567-5ccd-aefe-ab505e34eea2', '51bed5d5-ae7f-5ee2-a6db-1ce127278c30', 'studymate', 'middle-school/mathematics/whole-numbers-and-number-bases', 'Middle School · Mathematics · Whole numbers and number bases', 'Read the lesson first, then do the practice.', DATE_ADD(UTC_DATE(), INTERVAL 14 DAY), 'e2d8dde3-a2ed-57a7-94f3-9147679df535')
  ON DUPLICATE KEY UPDATE ref = VALUES(ref), title = VALUES(title), note = VALUES(note), status = 'open';
