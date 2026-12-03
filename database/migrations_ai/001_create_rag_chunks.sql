-- IQSkool — Create table rag_chunks in the iqskool_ai database (VECTOR)
--
-- File:    database/migrations_ai/001_create_rag_chunks.sql
-- Phase:   2 · Step 2.3 Self-hosted AI platform and AI tutor beta (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-02. Never edit after it has been applied; add a new migration instead.
--
-- Approved, published content cut into chunks with an embedding from the self-hosted embedding model, for retrieval
-- by the AI gateway. Learner conversations are never embedded. Re-embedding is keyed by embedding_model.
-- Applied with: php scripts/db-migrate.php --ai   (to DB_AI_NAME, default iqskool_ai; MariaDB 11.7+ for VECTOR)

CREATE TABLE IF NOT EXISTS rag_chunks (
  id CHAR(36) NOT NULL PRIMARY KEY,
  source_type VARCHAR(16) NOT NULL CHECK (source_type IN ('lesson','item_solution','glossary','ednet_resource','help')),
  source_id VARCHAR(140) NOT NULL,
  source_version INT NOT NULL DEFAULT 1,
  framework_code VARCHAR(20) NULL,
  band VARCHAR(8) NOT NULL,
  subject VARCHAR(40) NULL,
  language VARCHAR(10) NOT NULL DEFAULT 'en',
  content TEXT NOT NULL,
  embedding VECTOR(1024) NOT NULL,
  embedding_model VARCHAR(60) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_chunk_filter (band, subject, language),
  KEY ix_chunk_source (source_type, source_id),
  VECTOR INDEX (embedding) DISTANCE=cosine
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
