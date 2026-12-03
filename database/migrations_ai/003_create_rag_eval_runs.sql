-- IQSkool — Create table rag_eval_runs in the iqskool_ai database (VECTOR)
--
-- File:    database/migrations_ai/003_create_rag_eval_runs.sql
-- Phase:   2 · Step 2.3 Self-hosted AI platform and AI tutor beta (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-02. Never edit after it has been applied; add a new migration instead.
--
-- Results of evaluation runs per model deployment and prompt version (accuracy, safety, refusal and latency scores).
-- A deployment is promoted only when its run passes the gate (docs/ai-platform.md).
-- Applied with: php scripts/db-migrate.php --ai   (to DB_AI_NAME, default iqskool_ai; MariaDB 11.7+ for VECTOR)

CREATE TABLE IF NOT EXISTS rag_eval_runs (
  id CHAR(36) NOT NULL PRIMARY KEY,
  model_deployment VARCHAR(60) NOT NULL,
  template_id VARCHAR(60) NOT NULL,
  template_version VARCHAR(20) NOT NULL,
  eval_set VARCHAR(60) NOT NULL,
  cases INT NOT NULL,
  scores JSON NOT NULL,
  passed TINYINT(1) NOT NULL,
  started_at DATETIME(3) NOT NULL,
  finished_at DATETIME(3) NULL,
  CHECK (JSON_VALID(scores)),
  KEY ix_eval_deployment (model_deployment, started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
