-- IQSkool — Create table cnt_labs
--
-- File:    database/migrations/063_create_cnt_labs.sql
-- Phase:   1 · Step 1.1 Curriculum, content and authoring studio (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Interactive labs: a configuration for one of IQSkool's own lab engines (fraction bars, number line, graph plotter,
-- circuit, balance) shown at /learn/studymate/labs. Authored and reviewed in /author/labs; learners see published
-- labs for their level. config holds the engine's settings (for example {"min": -10, "max": 10, "target": 3}).

CREATE TABLE IF NOT EXISTS cnt_labs (
  id CHAR(36) NOT NULL PRIMARY KEY,
  slug VARCHAR(80) NOT NULL,
  title VARCHAR(200) NOT NULL,
  engine VARCHAR(20) NOT NULL CHECK (engine IN ('fraction_bars','number_line','graph_plot','balance','circuit')),
  level_code VARCHAR(20) NOT NULL,
  subject_code VARCHAR(40) NULL,
  topic_code VARCHAR(60) NULL,
  summary VARCHAR(500) NOT NULL DEFAULT '',
  instructions VARCHAR(1000) NOT NULL DEFAULT '',
  config JSON NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','review','published','retired')),
  author_id CHAR(36) NOT NULL,
  reviewer_id CHAR(36) NULL,
  published_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_lab_slug (slug),
  KEY ix_lab_level (level_code, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
