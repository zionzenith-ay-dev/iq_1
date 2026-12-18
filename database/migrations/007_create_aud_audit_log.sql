-- IQSkool — Create table aud_audit_log
--
-- File:    database/migrations/007_create_aud_audit_log.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for aud_audit_log).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS aud_audit_log (
  id CHAR(36) NOT NULL,
  at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  actor_type VARCHAR(8) NOT NULL CHECK (actor_type IN ('user','learner','staff','system','public')),
  actor_id CHAR(36) NULL,
  org_id CHAR(36) NULL,
  action VARCHAR(60) NOT NULL,
  target_type VARCHAR(30) NULL,
  target_id CHAR(36) NULL,
  ip_hash BINARY(32) NULL,
  request_id VARCHAR(40) NULL,
  details JSON NULL,
  PRIMARY KEY (id, at),
  KEY ix_aud_target (target_type, target_id),
  KEY ix_aud_actor (actor_type, actor_id, at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
PARTITION BY RANGE COLUMNS (at) (
  PARTITION p2026 VALUES LESS THAN ('2027-01-01'),
  PARTITION p2027 VALUES LESS THAN ('2028-01-01'),
  PARTITION p2028 VALUES LESS THAN ('2029-01-01'),
  PARTITION pmax VALUES LESS THAN (MAXVALUE)
);
