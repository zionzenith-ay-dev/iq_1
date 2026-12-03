-- IQSkool — Class group of a StudyMate roadmap (Elementary: Primary 1–2, 3–4, 5–6)
--
-- File:    database/migrations/215_alter_sm_roadmaps_stage.sql
-- Phase:   1 · Step 1.2 StudyMate activities (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- Elementary topics belong to a class group (content/studymate/elementary/*/subject.json "stage"). A gap check for a
-- class group tests that group and the groups before it; its roadmap closes the earlier gaps first, then teaches the
-- group itself. stage is NULL for a whole-subject roadmap and for levels without class groups.

ALTER TABLE sm_roadmaps
  ADD COLUMN IF NOT EXISTS stage VARCHAR(8) NULL AFTER subject_code;
