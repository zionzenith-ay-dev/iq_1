-- IQSkool — Create table en_etutor_rates
--
-- File:    database/migrations/229_create_en_etutor_rates.sql
-- Phase:   4 · Step 4.x EdNet marketplace — eTutor payouts and tutor KYC (docs/etutor-payouts.md, docs/paystack-integration.md §8a)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- Educator shares of the eTutoring add-on by tutor level (Tier 1 = platinum, Tier 2 = gold, Tier 3 = silver or not yet
-- ranked), editable at /admin/etutor-pricing. max_students caps a class cohort. own_bps: the teaching educator's share
-- for a learner they registered through their own link; assigned_bps: for a learner IQSkool placed in their class.
-- register_plan_bps / register_addon_bps: what an educator earns for a learner they registered but do not teach, on the
-- main plan and on the add-on, for the learner's first register_months paid months only. Basis points (1% = 100).

CREATE TABLE IF NOT EXISTS en_etutor_rates (
  tier VARCHAR(6) NOT NULL CHECK (tier IN ('tier1','tier2','tier3')),
  max_students SMALLINT NOT NULL CHECK (max_students BETWEEN 1 AND 50),
  own_bps INT NOT NULL CHECK (own_bps BETWEEN 0 AND 9000),
  assigned_bps INT NOT NULL CHECK (assigned_bps BETWEEN 0 AND 9000),
  register_plan_bps INT NOT NULL CHECK (register_plan_bps BETWEEN 0 AND 5000),
  register_addon_bps INT NOT NULL CHECK (register_addon_bps BETWEEN 0 AND 5000),
  register_months TINYINT NOT NULL DEFAULT 2 CHECK (register_months BETWEEN 0 AND 12),
  updated_by CHAR(36) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (tier)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
