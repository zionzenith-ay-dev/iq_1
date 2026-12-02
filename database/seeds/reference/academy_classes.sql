-- IQSkool — IQSkool Academy: the default classes every self-paced learner belongs to (production reference data)
--
-- File:    database/seeds/reference/academy_classes.sql
-- Step:    1.7 (docs/a0_dev.md) · docs/roles.md §Default classes
--
-- STATUS:  Written 2026-12-02. Idempotent (upserts with fixed UUIDs) — safe to re-run.
--
-- A learner who is not taught by a school class or an eTutor educator is placed in the IQSkool Academy class for their
-- plan tier and StudyMate level (class_default_sync()). The IQSkool lead tutor (config app.lead_tutor_email) is the
-- teacher of every Academy class: they set assignments and see progress like any class teacher.

INSERT INTO org_organizations (id, type, name) VALUES ('27e19ba5-d0b0-5b5b-9dc9-0bf26544c131', 'tutor_org', 'IQSkool Academy')
  ON DUPLICATE KEY UPDATE name = VALUES(name);
INSERT INTO cls_classes (id, org_id, name, class_level, created_by) VALUES ('7eaeb6c9-a202-5009-ad22-1d134235de56', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131', 'IQSkool Free · Elementary', 'elementary', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131')
  ON DUPLICATE KEY UPDATE name = VALUES(name), class_level = VALUES(class_level), status = 'active';
INSERT INTO cls_classes (id, org_id, name, class_level, created_by) VALUES ('6f250d8b-7a1b-56a1-9c59-61cf3830e340', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131', 'IQSkool Free · Middle School', 'middle-school', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131')
  ON DUPLICATE KEY UPDATE name = VALUES(name), class_level = VALUES(class_level), status = 'active';
INSERT INTO cls_classes (id, org_id, name, class_level, created_by) VALUES ('f6236dd3-94d5-5a4a-a11a-74a3f907db68', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131', 'IQSkool Free · High School', 'high-school', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131')
  ON DUPLICATE KEY UPDATE name = VALUES(name), class_level = VALUES(class_level), status = 'active';
INSERT INTO cls_classes (id, org_id, name, class_level, created_by) VALUES ('fac99d9e-f48c-5b78-a12d-91bf3129d7e4', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131', 'IQSkool Pro · Elementary', 'elementary', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131')
  ON DUPLICATE KEY UPDATE name = VALUES(name), class_level = VALUES(class_level), status = 'active';
INSERT INTO cls_classes (id, org_id, name, class_level, created_by) VALUES ('693ecd57-ee32-50ac-bbf7-8da161a44984', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131', 'IQSkool Pro · Middle School', 'middle-school', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131')
  ON DUPLICATE KEY UPDATE name = VALUES(name), class_level = VALUES(class_level), status = 'active';
INSERT INTO cls_classes (id, org_id, name, class_level, created_by) VALUES ('44e2fec1-eac6-59e4-8427-098217cf4e7f', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131', 'IQSkool Pro · High School', 'high-school', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131')
  ON DUPLICATE KEY UPDATE name = VALUES(name), class_level = VALUES(class_level), status = 'active';
INSERT INTO cls_classes (id, org_id, name, class_level, created_by) VALUES ('86cdc2ae-21c1-54a3-8dd1-46a29b8f8ad7', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131', 'IQSkool Elite · Elementary', 'elementary', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131')
  ON DUPLICATE KEY UPDATE name = VALUES(name), class_level = VALUES(class_level), status = 'active';
INSERT INTO cls_classes (id, org_id, name, class_level, created_by) VALUES ('7fad3010-aa16-5de4-94ef-d32fc08d78b4', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131', 'IQSkool Elite · Middle School', 'middle-school', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131')
  ON DUPLICATE KEY UPDATE name = VALUES(name), class_level = VALUES(class_level), status = 'active';
INSERT INTO cls_classes (id, org_id, name, class_level, created_by) VALUES ('68462954-717c-5e36-888a-aa26d153ca67', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131', 'IQSkool Elite · High School', 'high-school', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131')
  ON DUPLICATE KEY UPDATE name = VALUES(name), class_level = VALUES(class_level), status = 'active';
INSERT INTO cls_classes (id, org_id, name, class_level, created_by) VALUES ('6f764275-1353-50c1-9bce-a1bff35800e4', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131', 'IQSkool Genius · Elementary', 'elementary', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131')
  ON DUPLICATE KEY UPDATE name = VALUES(name), class_level = VALUES(class_level), status = 'active';
INSERT INTO cls_classes (id, org_id, name, class_level, created_by) VALUES ('01e467a8-2f64-52ad-a058-71182da12fa7', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131', 'IQSkool Genius · Middle School', 'middle-school', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131')
  ON DUPLICATE KEY UPDATE name = VALUES(name), class_level = VALUES(class_level), status = 'active';
INSERT INTO cls_classes (id, org_id, name, class_level, created_by) VALUES ('4554a941-a9c2-5b33-9b18-dfb82b5ce05d', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131', 'IQSkool Genius · High School', 'high-school', '27e19ba5-d0b0-5b5b-9dc9-0bf26544c131')
  ON DUPLICATE KEY UPDATE name = VALUES(name), class_level = VALUES(class_level), status = 'active';
