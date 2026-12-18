-- IQSkool — Create table ntf_deliveries
--
-- File:    database/migrations/093_create_ntf_deliveries.sql
-- Phase:   1 · Step 1.4 Learner home, gamification and notifications (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-20. Never edit after it has been applied; add a new migration instead.
--
-- One row per notification per channel. "in_app" rows are the notification centre (/notifications): an adult
-- (recipient_type user) or a child's learner profile (recipient_type learner). Email, SMS and WhatsApp rows record
-- what was sent and whether it was delivered. Partitioned by month (DATABASE.md §7): no foreign keys; the primary
-- key includes created_at; scripts/partition-maintenance.php adds the next partitions.
-- Table design: docs/DATABASE.md §3 (ntf_) and §7.

CREATE TABLE IF NOT EXISTS ntf_deliveries (
  id CHAR(36) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  recipient_type VARCHAR(8) NOT NULL CHECK (recipient_type IN ('user','learner')),
  recipient_id CHAR(36) NOT NULL,
  topic VARCHAR(30) NOT NULL,
  channel VARCHAR(10) NOT NULL CHECK (channel IN ('in_app','email','sms','whatsapp')),
  title VARCHAR(160) NOT NULL,
  body VARCHAR(500) NOT NULL DEFAULT '',
  link VARCHAR(255) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'sent' CHECK (status IN ('queued','sent','failed','read')),
  read_at DATETIME(3) NULL,
  dedupe_key VARCHAR(80) NULL,
  PRIMARY KEY (id, created_at),
  KEY ix_nd_recipient (recipient_type, recipient_id, channel, created_at),
  KEY ix_nd_dedupe (dedupe_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
PARTITION BY RANGE COLUMNS (created_at) (
  PARTITION p2026_11 VALUES LESS THAN ('2026-12-01'),
  PARTITION p2026_12 VALUES LESS THAN ('2027-01-01'),
  PARTITION p2027_01 VALUES LESS THAN ('2027-02-01'),
  PARTITION p2027_02 VALUES LESS THAN ('2027-03-01'),
  PARTITION p2027_03 VALUES LESS THAN ('2027-04-01'),
  PARTITION pmax VALUES LESS THAN (MAXVALUE)
);
