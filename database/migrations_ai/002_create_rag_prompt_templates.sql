-- IQSkool — Create table rag_prompt_templates in the iqskool_ai database (VECTOR)
--
-- File:    database/migrations_ai/002_create_rag_prompt_templates.sql
-- Phase:   2 · Step 2.3 Self-hosted AI platform and AI tutor beta (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-02. Never edit after it has been applied; add a new migration instead.
--
-- Versioned system prompts for each AI feature (tutor, hint, worksheet draft…), mirroring docs/PROMPT_LOG.md Part B.
-- One active version per template; changing a learner-facing prompt needs the safeguarding sign-off recorded here.
-- Applied with: php scripts/db-migrate.php --ai   (to DB_AI_NAME, default iqskool_ai; MariaDB 11.7+ for VECTOR)

CREATE TABLE IF NOT EXISTS rag_prompt_templates (
  id CHAR(36) NOT NULL PRIMARY KEY,
  template_id VARCHAR(60) NOT NULL,
  version VARCHAR(20) NOT NULL,
  body TEXT NOT NULL,
  model_deployment VARCHAR(60) NOT NULL,
  learner_facing TINYINT(1) NOT NULL DEFAULT 1,
  safety_reviewed_by VARCHAR(120) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','shadow','canary','active','retired')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_template_version (template_id, version),
  KEY ix_template_status (template_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
