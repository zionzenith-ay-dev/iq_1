-- IQSkool — Create table sm_attempts
--
-- File:    database/migrations/070_create_sm_attempts.sql
-- Phase:   1 · Step 1.2 StudyMate (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- Every answer to a StudyMate question. item_ref = "<level>/<subject>/<topic>#<index>" for questions in content files
-- (UUID item IDs come with the item bank, step 1.1). Not partitioned yet: monthly partitions are added by
-- scripts/partition-maintenance.php (step 3.6) once volume needs it; until then a normal table keeps the foreign key.
-- Table design: docs/DATABASE.md §5.6.

CREATE TABLE IF NOT EXISTS sm_attempts (
  id CHAR(36) NOT NULL PRIMARY KEY,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  org_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  session_id CHAR(36) NULL,
  item_ref VARCHAR(140) NOT NULL,
  context VARCHAR(12) NOT NULL CHECK (context IN ('practice','review','diagnostic','quest','assignment')),
  given TINYINT NULL,
  is_correct BOOLEAN NOT NULL,
  hints_used TINYINT NOT NULL DEFAULT 0,
  client_id VARCHAR(40) NULL,
  KEY ix_att_learner (learner_id, created_at),
  KEY ix_att_item (item_ref),
  KEY ix_att_session (session_id),
  CONSTRAINT fk_att_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
