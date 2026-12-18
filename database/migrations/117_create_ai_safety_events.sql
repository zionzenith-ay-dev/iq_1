-- IQSkool — Create table ai_safety_events
--
-- File:    database/migrations/117_create_ai_safety_events.sql
-- Phase:   2 · Step 2.3 Self-hosted AI platform and AI tutor beta (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- What the safety check did with a message: allowed, rewritten (personal details removed), blocked, or escalated (a
-- possible disclosure of harm, which also opens an urgent safeguarding report). Table design: DATABASE.md §5.13.

CREATE TABLE IF NOT EXISTS ai_safety_events (
  id CHAR(36) NOT NULL PRIMARY KEY,
  conversation_id CHAR(36) NOT NULL,
  stage VARCHAR(6) NOT NULL CHECK (stage IN ('input','output')),
  category VARCHAR(30) NOT NULL,
  action VARCHAR(10) NOT NULL CHECK (action IN ('allowed','rewritten','blocked','escalated')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_aise_conv (conversation_id),
  CONSTRAINT fk_aise_conv FOREIGN KEY (conversation_id) REFERENCES ai_conversations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
