-- IQSkool — Curriculum manager settings, ExamPrep difficulty bank, mock dates and the end-of-term mock
--
-- File:    database/migrations/257_pl081_curriculum_examprep_bank.sql
-- Phase:   1.1 curriculum · 2.1 ExamPrep (docs/a0_dev.md) · PL-081
--
-- STATUS:  Written 2026-12-17. Never edit after it has been applied; add a new migration instead.
--
-- 1. cur_topic_settings: the admin Curriculum manager (/admin/curriculum) can move a StudyMate topic to another term of
--    the subject diary, or hide it, without editing the reviewed subject.json. No row = the topic as reviewed.
-- 2. ep_items: the ExamPrep question bank by difficulty. 'std' mocks keep drawing the StudyMate practice questions;
--    'adv' items are imported from the StudyMate end-of-topic quizzes (different questions from practice); 'genius'
--    and 'super-kid' items are authored for ExamPrep only (content/examprep/bank/*.json). source_ref makes imports
--    idempotent.
-- 3. ep_cbt_sessions.difficulty and .kind: which bank a sitting drew from, and whether it was an exam mock or the
--    end-of-term mock. A learner may start one exam mock per exam per calendar month (scheduled mocks are exempt).
-- 4. ep_mock_plans: the date a learner sets for their next attempt at an exam mock ("Set date"). One per learner and exam.
-- 5. ep_exams.kind: 'external' exams (Common Entrance, BECE, WASSCE …) or the internal 'term' (end-of-term) exams, one
--    per class category. Term exams are not listed with the external exams; the learner's class picks one.

CREATE TABLE cur_topic_settings (
  level_code VARCHAR(16) NOT NULL,
  subject_code VARCHAR(60) NOT NULL,
  topic_code VARCHAR(80) NOT NULL,
  term TINYINT NULL,
  hidden TINYINT(1) NOT NULL DEFAULT 0,
  updated_by CHAR(36) NULL,
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (level_code, subject_code, topic_code),
  CONSTRAINT chk_curtopic_term CHECK (term IS NULL OR term BETWEEN 1 AND 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ep_items (
  id CHAR(36) NOT NULL,
  level_code VARCHAR(16) NOT NULL,
  subject_code VARCHAR(60) NOT NULL,
  topic_code VARCHAR(80) NOT NULL,
  difficulty VARCHAR(10) NOT NULL,
  question TEXT NOT NULL,
  options JSON NOT NULL,
  answer TINYINT NOT NULL,
  explanation TEXT NULL,
  source_ref VARCHAR(160) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  UNIQUE KEY uq_epitem_source (source_ref),
  KEY ix_epitem_pool (level_code, subject_code, difficulty, active),
  CONSTRAINT chk_epitem_diff CHECK (difficulty IN ('adv', 'genius', 'super-kid')),
  CONSTRAINT chk_epitem_answer CHECK (answer BETWEEN 0 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE ep_cbt_sessions
  ADD COLUMN difficulty VARCHAR(10) NOT NULL DEFAULT 'std' AFTER scheduled_id,
  ADD COLUMN kind VARCHAR(8) NOT NULL DEFAULT 'mock' AFTER difficulty,
  ADD KEY ix_cbt_month (learner_id, exam_code, started_at);

CREATE TABLE ep_mock_plans (
  learner_id CHAR(36) NOT NULL,
  exam_code VARCHAR(30) NOT NULL,
  planned_for DATE NOT NULL,
  difficulty VARCHAR(10) NOT NULL DEFAULT 'std',
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (learner_id, exam_code),
  KEY ix_mockplan_date (planned_for),
  CONSTRAINT fk_mockplan_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles (id) ON DELETE CASCADE,
  CONSTRAINT fk_mockplan_exam FOREIGN KEY (exam_code) REFERENCES ep_exams (code) ON DELETE CASCADE,
  CONSTRAINT chk_mockplan_diff CHECK (difficulty IN ('std', 'adv', 'genius', 'super-kid'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE ep_exams ADD COLUMN kind VARCHAR(8) NOT NULL DEFAULT 'external' AFTER is_cbt;
