-- IQSkool — Create table sys_webhook_deliveries
--
-- File:    database/migrations/131_create_sys_webhook_deliveries.sql
-- Phase:   2 · Step 2.6 App and partner API foundation (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- One row per event per subscription (unique, so an event is never queued twice). Retries back off (1, 5, 30 minutes,
-- 2 and 12 hours); after 6 attempts the delivery fails. Delivered rows are kept 30 days (scripts/retention-cleanup.php).

CREATE TABLE IF NOT EXISTS sys_webhook_deliveries (
  id CHAR(36) NOT NULL PRIMARY KEY,
  subscription_id CHAR(36) NOT NULL,
  event_id CHAR(36) NOT NULL,
  event_type VARCHAR(60) NOT NULL,
  payload JSON NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','delivered','failed')),
  attempts SMALLINT NOT NULL DEFAULT 0,
  last_status_code SMALLINT NULL,
  next_attempt_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  delivered_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_whd_event (subscription_id, event_id),
  KEY ix_whd_due (status, next_attempt_at),
  CHECK (JSON_VALID(payload)),
  CONSTRAINT fk_whd_sub FOREIGN KEY (subscription_id) REFERENCES sys_webhook_subscriptions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
