-- IQSkool — Same collation on every table: convert the five tables from migrations 249 and 250 to utf8mb4_unicode_ci
--
-- File:    database/migrations/252_fix_collation_new_tables.sql
-- Phase:   0 · Step 0.4 Database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-16. Never edit after it has been applied; add a new migration instead.
--
-- Migrations 249 and 250 created their tables without COLLATE, so they took the server's default collation. On XAMPP
-- (MariaDB 10.4 with collation-server = utf8mb4_general_ci) that differs from every other table (utf8mb4_unicode_ci),
-- and joins such as en_dev_plans.subscription_id = en_mentor_subscriptions.id fail with error 1267 "Illegal mix of
-- collations". Converting is safe everywhere: on a server where the tables are already utf8mb4_unicode_ci it changes
-- nothing. tests/Unit/MigrationRulesTest.php now requires COLLATE=utf8mb4_unicode_ci on every new table.

ALTER TABLE ol_sponsor_members CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE ol_sponsor_seats CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE ol_prizes CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE en_dev_plans CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE en_dev_plan_items CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
