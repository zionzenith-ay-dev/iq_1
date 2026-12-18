-- IQSkool — Create table ai_feedback
--
-- File:    database/migrations/116_create_ai_feedback.sql
-- Phase:   2 · Step 2.3 Self-hosted AI platform (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- A thumbs up or down (and an optional reason) on one AI reply, from the learner or the adult who saw it. Used in the
-- evaluation set and to spot weak answers; kept with the conversation's retention.

CREATE TABLE IF NOT EXISTS ai_feedback (
id CHAR(36) NOT NULL PRIMARY KEY,
  message_id CHAR(36) NOT NULL,
  conversation_id CHAR(36) NOT NULL,
  rated_by CHAR(36) NOT NULL,
  rating TINYINT NOT NULL CHECK (rating IN (-1, 1)),
  reason VARCHAR(20) NULL CHECK (reason IN ('wrong','unclear','too_long','unsafe','helpful','other')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_aif (message_id, rated_by),
  KEY ix_aif_conv (conversation_id),
  CONSTRAINT fk_aif_conv FOREIGN KEY (conversation_id) REFERENCES ai_conversations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
