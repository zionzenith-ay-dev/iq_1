-- IQSkool — The learner's StudyMate class category, and the compulsory special-kid onboarding
--
-- File:    database/migrations/254_add_studymate_level_and_special_onboarding.sql
-- Phase:   4 · Step 4.x EdNet mentoring (docs/a0_dev.md) · PL-075
--
-- STATUS:  Written 2026-12-16. Never edit after it has been applied; add a new migration instead.
--
-- prf_learner_profiles.studymate_level: the class category the learner's StudyMate subscription is for (elementary,
-- middle-school, high-school or a-level). The pricing page asks for it with the student's age; checkout keeps it on the
-- child's profile. NULL means "from the age band" (as before). The learner dashboard shows only this category.
--
-- en_special_onboarding: every special-needs programme starts with a compulsory onboarding session with the parent and
-- the child. The parent asks for it (needs such as ADHD, dyslexia or dyscalculia, concerns and free times); an approved
-- specialist schedules it, evaluates the child and maps a weekly schedule, then recommends subject-specific or general
-- learning programmes. Special-needs programmes can only be booked once the child's onboarding is completed.

ALTER TABLE prf_learner_profiles ADD COLUMN studymate_level VARCHAR(16) NULL AFTER band_override;

CREATE TABLE en_special_onboarding (
  id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  guardian_user_id CHAR(36) NOT NULL,
  specialist_user_id CHAR(36) NULL,
  needs VARCHAR(300) NOT NULL DEFAULT '[]',
  concerns VARCHAR(800) NULL,
  availability VARCHAR(300) NOT NULL DEFAULT '[]',
  status VARCHAR(12) NOT NULL DEFAULT 'requested',
  scheduled_at DATETIME(3) NULL,
  meeting_link VARCHAR(300) NULL,
  evaluation VARCHAR(2000) NULL,
  schedule_map VARCHAR(600) NULL,
  track VARCHAR(10) NULL,
  completed_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  KEY ix_onb_learner (learner_id, status),
  KEY ix_onb_specialist (specialist_user_id, status),
  KEY ix_onb_status (status, created_at),
  CONSTRAINT chk_onb_status CHECK (status IN ('requested', 'scheduled', 'completed', 'cancelled')),
  CONSTRAINT chk_onb_track CHECK (track IS NULL OR track IN ('subject', 'general', 'both'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
