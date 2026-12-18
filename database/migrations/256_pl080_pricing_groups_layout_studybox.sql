-- IQSkool — Prices per class category, family/school group plans, USD transfer accounts, dashboard layout settings,
-- My Studybox (planner, diary, capacity builder, study forum) and the StudyMate Final Round
--
-- File:    database/migrations/256_pl080_pricing_groups_layout_studybox.sql
-- Phase:   0.9 billing · 1.2 StudyMate (docs/a0_dev.md) · PL-080
--
-- STATUS:  Written 2026-12-17. Never edit after it has been applied; add a new migration instead.
--
-- 1. cat_prices.level_code: a plan can have its own price for a class category (elementary, middle-school,
--    high-school, a-level). NULL = every category (the Elementary list price). billing_price() prefers the row for the
--    learner's category and falls back to the NULL row.
-- 2. Group plans (the Family & school builder on /pricing): one row per group (who buys, family or school, term,
--    status, how it is paid) with one row per student (plan tier and class category, the price used, the amount after
--    the group discount) and the add-ons per student (TechKids course, Resource Hub item). Paid online with Paystack
--    or Flutterwave through the normal invoice (bil_invoices.checkout_ref), or by direct USD transfer (Grey or Cleva),
--    which finance confirms. bil_group_discounts holds the group discount by group size (admin-editable).
-- 3. bil_transfer_accounts: the USD (or other) bank accounts payers transfer to (Grey, Cleva or a plain bank). Entered
--    by finance in the console, never committed to the repository. No rows are seeded.
-- 4. ui_layout_settings: the admin Layout manager switches the dashboard right sidebar on or off per dashboard role.
-- 5. My Studybox (replaces "My roadmap" in the menu; the roadmap is one part of it): planner items with schedule,
--    reminder and study mode; diary entries (objective, challenge, special moment, target); capacity builder
--    (skill, talent, hobby, project); study forum posts (pre-moderated, first names only, no private messages).
-- 6. sm_final_rounds: the serious end-of-term Final Round in practice — every topic of a term, at most 2 attempts.

ALTER TABLE cat_prices ADD COLUMN level_code VARCHAR(16) NULL AFTER interval_count;
ALTER TABLE cat_prices DROP INDEX uq_price, ADD UNIQUE KEY uq_price (product_id, region_code, currency, billing_interval, interval_count, level_code, active_from);

CREATE TABLE bil_group_discounts (
  id CHAR(36) NOT NULL,
  kind VARCHAR(8) NOT NULL,
  min_learners SMALLINT NOT NULL,
  discount_bps INT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  UNIQUE KEY uq_gdisc (kind, min_learners),
  CONSTRAINT chk_gdisc_kind CHECK (kind IN ('family', 'school')),
  CONSTRAINT chk_gdisc_bps CHECK (discount_bps >= 0 AND discount_bps <= 5000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bil_group_plans (
  id CHAR(36) NOT NULL,
  token CHAR(32) NOT NULL,
  kind VARCHAR(8) NOT NULL,
  buyer_user_id CHAR(36) NULL,
  org_id CHAR(36) NULL,
  school_name VARCHAR(160) NULL,
  term_months TINYINT NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'NGN',
  subtotal_minor BIGINT NOT NULL DEFAULT 0,
  discount_bps INT NOT NULL DEFAULT 0,
  discount_minor BIGINT NOT NULL DEFAULT 0,
  total_minor BIGINT NOT NULL DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'draft',
  pay_method VARCHAR(16) NULL,
  invoice_id CHAR(36) NULL,
  pay_currency CHAR(3) NULL,
  pay_amount_minor BIGINT NULL,
  fx_rate DECIMAL(18,8) NULL,
  transfer_account_id CHAR(36) NULL,
  starts_at DATETIME(3) NULL,
  ends_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  UNIQUE KEY uq_gplan_token (token),
  KEY ix_gplan_buyer (buyer_user_id, status),
  KEY ix_gplan_invoice (invoice_id),
  KEY ix_gplan_status (status, created_at),
  CONSTRAINT chk_gplan_kind CHECK (kind IN ('family', 'school')),
  CONSTRAINT chk_gplan_term CHECK (term_months IN (3, 6, 12)),
  CONSTRAINT chk_gplan_status CHECK (status IN ('draft', 'quote_requested', 'pending_payment', 'awaiting_transfer', 'active', 'expired', 'canceled')),
  CONSTRAINT chk_gplan_pay CHECK (pay_method IS NULL OR pay_method IN ('paystack', 'flutterwave', 'usd_grey', 'usd_cleva', 'bank_transfer'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bil_group_plan_members (
  id CHAR(36) NOT NULL,
  group_plan_id CHAR(36) NOT NULL,
  position SMALLINT NOT NULL,
  student_name VARCHAR(80) NOT NULL,
  learner_id CHAR(36) NULL,
  level_code VARCHAR(16) NOT NULL,
  tier VARCHAR(8) NOT NULL,
  price_id CHAR(36) NULL,
  list_amount_minor BIGINT NOT NULL DEFAULT 0,
  amount_minor BIGINT NOT NULL DEFAULT 0,
  status VARCHAR(12) NOT NULL DEFAULT 'pending',
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  UNIQUE KEY uq_gmember_pos (group_plan_id, position),
  KEY ix_gmember_learner (learner_id, status),
  CONSTRAINT fk_gmember_plan FOREIGN KEY (group_plan_id) REFERENCES bil_group_plans (id) ON DELETE CASCADE,
  CONSTRAINT chk_gmember_tier CHECK (tier IN ('free', 'pro', 'elite', 'genius')),
  CONSTRAINT chk_gmember_status CHECK (status IN ('pending', 'active', 'unlinked', 'canceled'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bil_group_plan_addons (
  id CHAR(36) NOT NULL,
  member_id CHAR(36) NOT NULL,
  kind VARCHAR(12) NOT NULL,
  ref VARCHAR(100) NOT NULL,
  title VARCHAR(200) NOT NULL,
  amount_minor BIGINT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  UNIQUE KEY uq_gaddon (member_id, kind, ref),
  CONSTRAINT fk_gaddon_member FOREIGN KEY (member_id) REFERENCES bil_group_plan_members (id) ON DELETE CASCADE,
  CONSTRAINT chk_gaddon_kind CHECK (kind IN ('techkids', 'resource'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bil_transfer_accounts (
  id CHAR(36) NOT NULL,
  provider VARCHAR(12) NOT NULL,
  currency CHAR(3) NOT NULL,
  label VARCHAR(80) NOT NULL,
  bank_name VARCHAR(120) NOT NULL,
  account_name VARCHAR(160) NOT NULL,
  account_number VARCHAR(40) NOT NULL,
  routing_number VARCHAR(40) NULL,
  swift_code VARCHAR(20) NULL,
  bank_address VARCHAR(255) NULL,
  instructions VARCHAR(500) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_by CHAR(36) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  KEY ix_xfer_active (active, provider, currency),
  CONSTRAINT chk_xfer_provider CHECK (provider IN ('grey', 'cleva', 'bank'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ui_layout_settings (
  dashboard VARCHAR(30) NOT NULL,
  right_sidebar TINYINT(1) NOT NULL DEFAULT 1,
  updated_by CHAR(36) NULL,
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (dashboard)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sm_planner_items (
  id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  title VARCHAR(160) NOT NULL,
  subject_code VARCHAR(60) NULL,
  mode VARCHAR(16) NOT NULL,
  planned_for DATE NOT NULL,
  start_time TIME NULL,
  minutes SMALLINT NOT NULL DEFAULT 30,
  remind_at DATETIME(3) NULL,
  status VARCHAR(8) NOT NULL DEFAULT 'planned',
  done_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  KEY ix_plan_learner (learner_id, planned_for),
  KEY ix_plan_remind (remind_at, status),
  CONSTRAINT chk_plan_status CHECK (status IN ('planned', 'done', 'skipped')),
  CONSTRAINT chk_plan_minutes CHECK (minutes BETWEEN 5 AND 600)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sm_diary_entries (
  id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  kind VARCHAR(10) NOT NULL,
  body VARCHAR(600) NOT NULL,
  entry_date DATE NOT NULL,
  achieved_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  KEY ix_diary_learner (learner_id, entry_date),
  CONSTRAINT chk_diary_kind CHECK (kind IN ('objective', 'challenge', 'moment', 'target'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sm_capacity_items (
  id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  kind VARCHAR(8) NOT NULL,
  title VARCHAR(120) NOT NULL,
  notes VARCHAR(500) NULL,
  progress_pct TINYINT NOT NULL DEFAULT 0,
  next_step VARCHAR(200) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  KEY ix_cap_learner (learner_id, kind),
  CONSTRAINT chk_cap_kind CHECK (kind IN ('skill', 'talent', 'hobby', 'project')),
  CONSTRAINT chk_cap_pct CHECK (progress_pct BETWEEN 0 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sm_forum_posts (
  id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  level_code VARCHAR(16) NOT NULL,
  subject_code VARCHAR(60) NULL,
  parent_id CHAR(36) NULL,
  body VARCHAR(1000) NOT NULL,
  moderation VARCHAR(10) NOT NULL DEFAULT 'pending',
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  KEY ix_forum_level (level_code, moderation, created_at),
  KEY ix_forum_parent (parent_id),
  KEY ix_forum_learner (learner_id),
  CONSTRAINT chk_forum_mod CHECK (moderation IN ('pending', 'approved', 'removed'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sm_final_rounds (
  id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  level_code VARCHAR(16) NOT NULL,
  subject_code VARCHAR(60) NOT NULL,
  stage VARCHAR(8) NOT NULL DEFAULT '',
  term TINYINT NOT NULL,
  attempt_no TINYINT NOT NULL,
  correct SMALLINT NOT NULL,
  total SMALLINT NOT NULL,
  pct TINYINT NOT NULL,
  passed TINYINT(1) NOT NULL DEFAULT 0,
  answers TEXT NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  UNIQUE KEY uq_final_attempt (learner_id, level_code, subject_code, stage, term, attempt_no),
  CONSTRAINT chk_final_attempt CHECK (attempt_no IN (1, 2)),
  CONSTRAINT chk_final_term CHECK (term BETWEEN 1 AND 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Each child's subscription from a paid group plan points back at the group (bil_subscriptions per child, set by gp_invoice_paid()).
ALTER TABLE bil_subscriptions ADD COLUMN group_plan_id CHAR(36) NULL AFTER org_id, ADD KEY ix_sub_group (group_plan_id);
