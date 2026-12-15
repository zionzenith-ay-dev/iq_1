-- IQSkool — Create tables ol_sponsor_members, ol_sponsor_seats and ol_prizes (the sponsor dashboard)
--
-- File:    database/migrations/249_create_ol_sponsor_seats_prizes.sql
-- Phase:   2 · Step 2.3 Olympiad (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-15. Never edit after it has been applied; add a new migration instead.
--
-- A sponsor (ol_sponsors) is an organisation; ol_sponsor_members links the people who sign in for it. A sponsor can
-- fund plan seats for a school or club (ol_sponsor_seats: how many, for which plan and term, how many are in use) and
-- put up Olympiad prizes (ol_prizes: per contest and place). The sponsor dashboard only ever shows totals and
-- schools, never a child's name or data (docs/roles.md, sponsor). A prize's winner is shown as the public initials name
-- that the Olympiad results page already uses.

CREATE TABLE IF NOT EXISTS ol_sponsor_members (
  sponsor_id CHAR(36) NOT NULL,
  user_id CHAR(36) NOT NULL,
  role VARCHAR(10) NOT NULL DEFAULT 'manager' CHECK (role IN ('manager','viewer')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (sponsor_id, user_id),
  KEY ix_olsm_user (user_id)
);

CREATE TABLE IF NOT EXISTS ol_sponsor_seats (
  id CHAR(36) PRIMARY KEY,
  sponsor_id CHAR(36) NOT NULL,
  org_id CHAR(36) NOT NULL,
  plan_code VARCHAR(40) NOT NULL DEFAULT 'plan.pro',
  seats SMALLINT NOT NULL CHECK (seats > 0),
  seats_used SMALLINT NOT NULL DEFAULT 0,
  starts_on DATE NOT NULL,
  ends_on DATE NOT NULL,
  note VARCHAR(300) NOT NULL DEFAULT '',
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_olss_sponsor (sponsor_id),
  KEY ix_olss_org (org_id)
);

CREATE TABLE IF NOT EXISTS ol_prizes (
  id CHAR(36) PRIMARY KEY,
  sponsor_id CHAR(36) NOT NULL,
  contest_id CHAR(36) NOT NULL,
  place_label VARCHAR(40) NOT NULL,
  description VARCHAR(300) NOT NULL,
  value_minor BIGINT NOT NULL DEFAULT 0,
  status VARCHAR(10) NOT NULL DEFAULT 'offered' CHECK (status IN ('offered','awarded','delivered')),
  winner_public_name VARCHAR(60) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_olp_sponsor (sponsor_id),
  KEY ix_olp_contest (contest_id)
);
