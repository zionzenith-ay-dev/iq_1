-- IQSkool — Mentoring development areas and growth plans (en_mentor_offers.areas, en_dev_plans, en_dev_plan_items)
--
-- File:    database/migrations/250_create_en_dev_plans.sql
-- Phase:   4 · Step 4.x Mentoring (docs/a0_dev.md, FR-EN-18)
--
-- STATUS:  Written 2026-12-15. Never edit after it has been applied; add a new migration instead.
--
-- Mentoring now covers a child's whole development, not only school subjects (PL-071): academic support, skills,
-- talent, career choices, course or field selection, study habits, character and leadership, and wellbeing.
--   * en_mentor_offers.areas: the development areas a programme covers (JSON list of keys from MENTORING_AREAS).
--   * en_dev_plans: one growth plan per mentoring subscription, kept by the mentor and shared read-only with the family
--     and the learner. strengths holds the strength-discovery scores (JSON: domain => 1..5) and strengths_note the
--     evidence; interests and aspirations are the learner's own words.
--   * en_dev_plan_items: the plan's steps — goals, training (what to learn or practise next), opportunities
--     (competitions, programmes, scholarships; text only, never a shopping or affiliate link) and milestones — each
--     with its area, an optional due date and a status.
-- VARCHAR JSON columns (not LONGTEXT) keep a literal DEFAULT that works on MariaDB 10.4+ and MySQL 8.4.

ALTER TABLE en_mentor_offers ADD COLUMN areas VARCHAR(300) NOT NULL DEFAULT '[]' AFTER subject;

CREATE TABLE IF NOT EXISTS en_dev_plans (
  id CHAR(36) PRIMARY KEY,
  subscription_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  tutor_user_id CHAR(36) NOT NULL,
  focus_areas VARCHAR(300) NOT NULL DEFAULT '[]',
  strengths VARCHAR(1000) NOT NULL DEFAULT '{}',
  strengths_note VARCHAR(1000) NOT NULL DEFAULT '',
  interests VARCHAR(500) NOT NULL DEFAULT '',
  aspirations VARCHAR(500) NOT NULL DEFAULT '',
  status VARCHAR(10) NOT NULL DEFAULT 'active' CHECK (status IN ('active','completed')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY ux_edp_sub (subscription_id),
  KEY ix_edp_learner (learner_id),
  KEY ix_edp_tutor (tutor_user_id)
);

CREATE TABLE IF NOT EXISTS en_dev_plan_items (
  id CHAR(36) PRIMARY KEY,
  plan_id CHAR(36) NOT NULL,
  kind VARCHAR(12) NOT NULL CHECK (kind IN ('goal','training','opportunity','milestone')),
  area VARCHAR(20) NOT NULL,
  title VARCHAR(160) NOT NULL,
  detail VARCHAR(600) NOT NULL DEFAULT '',
  provider VARCHAR(120) NOT NULL DEFAULT '',
  due_on DATE NULL,
  status VARCHAR(8) NOT NULL DEFAULT 'todo' CHECK (status IN ('todo','doing','done','missed')),
  sort_order SMALLINT NOT NULL DEFAULT 0,
  created_by CHAR(36) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_edpi_plan (plan_id, kind, sort_order)
);
