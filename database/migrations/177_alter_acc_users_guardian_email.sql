-- IQSkool — 177: acc_users.guardian_email
-- Students aged 13–17 who register themselves name a parent or guardian. The address is kept here only
-- until the guardian gives consent (then cleared). Spec: docs/auth-guide.md §3 · docs/safeguarding-and-child-safety.md
ALTER TABLE acc_users
  ADD COLUMN guardian_email VARCHAR(254) NULL AFTER birth_month;
