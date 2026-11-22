-- IQSkool — Alter table en_resources: add body
--
-- File:    database/migrations/199_alter_en_resources_body.sql
-- Phase:   2 · Step 2.4 EdNet v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- Teachers can contribute their own resources (worksheets, lesson notes, schemes of work, rubrics, question sets).
-- The text goes here; contributed resources start "in_review" and are published by EdNet staff (/admin/ednet).

ALTER TABLE en_resources ADD COLUMN IF NOT EXISTS body MEDIUMTEXT NULL AFTER summary;
