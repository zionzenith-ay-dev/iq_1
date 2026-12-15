-- IQSkool — Data: move the launch announcement to the new launch date
--
-- File:    database/migrations/247_update_launch_announcement.sql
-- Phase:   0 · Step 0.6 Public website (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-15. Never edit after it has been applied; add a new migration instead.
--
-- The launch date moved from April 2027 to 1 January 2027 (PL-067). Databases seeded before this change still hold
-- the old launch message in ntf_announcements. This updates that one row (by its fixed id) only if an admin has not
-- already changed its text, and ends it at launch: 1 January 2027 00:00 in Lagos = 31 December 2026 23:00 UTC.
-- Fresh installs get the new text from database/seeds/reference/announcements.sql. No row: nothing happens.

UPDATE ntf_announcements
   SET message = 'IQSkool launches in Nigeria on 1 January 2027. Pilot schools and families are joining now.',
       ends_at = '2026-12-31 23:00:00'
 WHERE id = '5b0c7a2e-0d1f-5e64-9a37-2f6c1e8d4a01'
   AND message = 'IQSkool launches in Nigeria in April 2027. Pilot schools and families are joining now.';
