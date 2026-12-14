-- IQSkool — Create table qf_registrations
--
-- File:    database/migrations/242_create_qf_registrations.sql
-- Phase:   0 · Step 0.6 Public website (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-14. Never edit after it has been applied; add a new migration instead.
--
-- Q-fit Academy club registrations from /q-fit-academy/register (separate from IQSkool account sign-up): a parent or
-- guardian registers a child for chess, taekwondo or both at one of the two physical locations (Akobo or University of
-- Ibadan). The club team contacts the family to confirm a first session; no payment is taken here. reference is shown
-- to the family (QF-XXXXXX). Personal data: guardian contact details and the child's first and last name and date of
-- birth only; deleted 24 months after the last status change (docs/DATABASE.md §13). Table design: §5.16.

CREATE TABLE IF NOT EXISTS qf_registrations (
  id CHAR(36) PRIMARY KEY,
  reference VARCHAR(12) NOT NULL,
  location VARCHAR(12) NOT NULL CHECK (location IN ('akobo','ui')),
  programme VARCHAR(12) NOT NULL CHECK (programme IN ('chess','taekwondo','both')),
  child_name VARCHAR(120) NOT NULL,
  child_dob DATE NOT NULL,
  experience VARCHAR(12) NOT NULL DEFAULT 'none' CHECK (experience IN ('none','some','competes')),
  guardian_name VARCHAR(120) NOT NULL,
  guardian_email VARCHAR(254) NOT NULL,
  guardian_phone VARCHAR(30) NOT NULL,
  preferred_days VARCHAR(40) NOT NULL DEFAULT '',
  notes VARCHAR(1000) NOT NULL DEFAULT '',
  consent_at DATETIME(3) NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'new' CHECK (status IN ('new','contacted','enrolled','cancelled')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_qfr_reference (reference),
  KEY ix_qfr_status (location, status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
