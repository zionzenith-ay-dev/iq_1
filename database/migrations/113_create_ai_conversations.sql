-- IQSkool — Create table ai_conversations
--
-- File:    database/migrations/113_create_ai_conversations.sql
-- Phase:   2 · Step 2.3 Self-hosted AI platform and AI tutor beta (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- One study-helper conversation about a topic. Pseudonymous (subject_pseudo_id, never the learner ID) as in
-- DATABASE.md §5.13. model_deployment is "guided-hints" until the self-hosted gateway is live. Kept 30 days for
-- safety review, then deleted by the retention job.

CREATE TABLE IF NOT EXISTS ai_conversations (
  id CHAR(36) NOT NULL PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  subject_pseudo_id CHAR(36) NOT NULL,
  feature VARCHAR(24) NOT NULL CHECK (feature IN ('tutor','hint','code_feedback','essay_feedback','ednet_lesson_plan')),
  context_ref JSON NULL,
  model_deployment VARCHAR(60) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_aic_subject (subject_pseudo_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
