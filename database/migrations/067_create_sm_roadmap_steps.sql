-- IQSkool — Create table sm_roadmap_steps
--
-- File:    database/migrations/067_create_sm_roadmap_steps.sql
-- Phase:   1 · Step 1.2 StudyMate (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- The ordered steps of a roadmap: read a topic's lesson, then master its practice. 'skipped' = the placement test showed
-- the learner already knows the topic. 'todo' and 'done' are worked out from sm_topic_progress when the roadmap is shown.
-- Table design: docs/DATABASE.md §5.6.

CREATE TABLE IF NOT EXISTS sm_roadmap_steps (
  roadmap_id CHAR(36) NOT NULL,
  position INT NOT NULL,
  kind VARCHAR(10) NOT NULL CHECK (kind IN ('lesson','practice','lab','quiz','quest')),
  topic_code VARCHAR(60) NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'todo' CHECK (status IN ('todo','in_progress','done','skipped')),
  due_on DATE NULL,
  PRIMARY KEY (roadmap_id, position),
  CONSTRAINT fk_rs_rm FOREIGN KEY (roadmap_id) REFERENCES sm_roadmaps(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
