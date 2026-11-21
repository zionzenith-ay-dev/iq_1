-- IQSkool — Who wrote an IQSkool-owned Resource Hub item (eBooks and workbooks from the authoring studio)
--
-- File:    database/migrations/191_alter_rs_items_author.sql
-- Phase:   2 · Step 2.7 Resource Hub (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- author_user_id links an eBook or workbook to the author who drafted it in /author/ebooks, so their sales and
-- royalties show on /author/earnings. Admins still review and publish every item.

ALTER TABLE rs_items
  ADD COLUMN IF NOT EXISTS author_user_id UUID NULL,
  ADD KEY IF NOT EXISTS ix_rs_author (author_user_id);
