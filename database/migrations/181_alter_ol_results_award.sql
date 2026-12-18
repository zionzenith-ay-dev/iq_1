-- IQSkool — 181: widen ol_results.award so 'participation' fits
--
-- File:    database/migrations/181_alter_ol_results_award.sql
-- Phase:   3 · Step 3.1 Olympiad (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.

ALTER TABLE ol_results
  MODIFY award VARCHAR(16) NULL;
ALTER TABLE ol_results DROP CONSTRAINT chk_ol_results_award;
ALTER TABLE ol_results ADD CONSTRAINT chk_ol_results_award CHECK (award IN ('gold','silver','bronze','merit','participation'));
