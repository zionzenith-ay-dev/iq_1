-- IQSkool — Short card summary and display order for specialist programmes (en_mentor_offers.summary, sort_order)
--
-- File:    database/migrations/253_add_en_mentor_offers_summary.sql
-- Phase:   4 · Step 4.x EdNet mentoring (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-16. Never edit after it has been applied; add a new migration instead.
--
-- The EdNet page shows the open specialist programmes as a three-column section before "How it works" (PL-074). The
-- cards must stay short, so each programme gets a one-line summary (at most 140 characters) that the mentor writes
-- at /tutor/mentoring and an admin can edit at /admin/mentors. When it is empty the card shows the first sentence of
-- the description. sort_order lets an admin put programmes first (lower first; 100 is the default).

ALTER TABLE en_mentor_offers ADD COLUMN summary VARCHAR(140) NULL AFTER title;
ALTER TABLE en_mentor_offers ADD COLUMN sort_order SMALLINT NOT NULL DEFAULT 100 AFTER status;
