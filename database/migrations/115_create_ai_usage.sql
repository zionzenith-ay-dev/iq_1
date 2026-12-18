-- IQSkool — Create table ai_usage
--
-- File:    database/migrations/115_create_ai_usage.sql
-- Phase:   2 · Step 2.3 Self-hosted AI platform (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- Every call to the self-hosted AI gateway, for capacity planning and per-organisation limits: feature, model
-- deployment, tokens, GPU time and whether the answer came from the cache. No prompt or reply text is stored here.
-- Partitioned by month (scripts/partition-maintenance.php keeps months ahead open).

CREATE TABLE IF NOT EXISTS ai_usage (
id CHAR(36) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  org_id CHAR(36) NOT NULL,
  feature VARCHAR(24) NOT NULL,
  model_deployment VARCHAR(60) NOT NULL,
  prompt_tokens INT NOT NULL,
  completion_tokens INT NOT NULL,
  gpu_ms INT NULL,
  cached TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id, created_at),
  KEY ix_aiu_org (org_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
PARTITION BY RANGE COLUMNS (created_at) (
  PARTITION p2026_12 VALUES LESS THAN ('2027-01-01'),
  PARTITION p2027_01 VALUES LESS THAN ('2027-02-01'),
  PARTITION pmax VALUES LESS THAN (MAXVALUE)
);
