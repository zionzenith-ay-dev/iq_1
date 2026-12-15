-- IQSkool — Announcement bar: the launch announcement (ntf_announcements)
--
-- File:    database/seeds/reference/announcements.sql
-- Step:    0.6 (docs/a0_dev.md) · Admin page: /admin/announcements
--
-- The pre-launch message that used to be fixed in lang/en/marketing.php. It runs until launch (1 January 2027, 00:00 in
-- Lagos = 31 December 2026 23:00 UTC), then expires and stays on record. INSERT IGNORE: re-seeding never overwrites
-- changes made in /admin/announcements. Load with: php scripts/db-seed.php

INSERT IGNORE INTO ntf_announcements (id, message, link_url, link_text, tone, priority, starts_at, ends_at, status) VALUES
  ('5b0c7a2e-0d1f-5e64-9a37-2f6c1e8d4a01', 'IQSkool launches in Nigeria on 1 January 2027. Pilot schools and families are joining now.', '/start', 'Start free', 'info', 0, '2026-12-01 00:00:00', '2026-12-31 23:00:00', 'active');
