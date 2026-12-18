# IQSkool — Database Architecture (MariaDB)

> Owner: Tech lead · Last reviewed: 2026-11-19 · Status: Current
> Purpose: data stores, conventions, table prefixes, designs, tenant isolation, scaling and lifecycle. The built tables and columns are generated in [data-dictionary.md](./data-dictionary.md). Related: [ARCHITECTURE.md](./ARCHITECTURE.md) · [privacy-engineering.md](./privacy-engineering.md)

> Companion to [ARCHITECTURE.md](./ARCHITECTURE.md) · dev timeline: [a0_dev.md](./a0_dev.md). This document defines the data stores, conventions, table prefixes, table designs (MariaDB DDL), tenant isolation, scaling and lifecycle rules for the platform.
>
> **Technology:** **MariaDB 11.8 LTS** with InnoDB, used from plain PHP 8.3 through PDO (no framework, no ORM). Redis 7 for sessions, cache, queues and leaderboards. Object storage for files.
>
> **Last updated:** 2026-11-18 · **Status of migrations:** 62 written and applied (phase 0 tables + tables the public site reads, incl. `rs_`); the rest are placeholders until their steps

---

## Contents

1. [Store topology](#1-store-topology)
2. [Design conventions](#2-design-conventions)
3. [Table prefix map (module → tables)](#3-table-prefix-map)
4. [Entity-relationship overview](#4-entity-relationship-overview)
5. [Table definitions (MariaDB DDL)](#5-table-definitions-mariadb-ddl)
6. [Multi-tenant isolation](#6-multi-tenant-isolation)
7. [Indexing and partitioning](#7-indexing-and-partitioning)
8. [Redis keyspace design](#8-redis-keyspace-design)
9. [Analytics tables](#9-analytics-tables)
10. [Vector store for self-hosted AI](#10-vector-store-for-self-hosted-ai)
11. [Object storage layout](#11-object-storage-layout)
12. [Migrations, HA, backup and scaling path](#12-migrations-ha-backup-and-scaling-path)
13. [Retention, erasure and residency](#13-retention-erasure-and-residency)

---

## 1. Store topology

MariaDB is the **only system of record**. Redis and object-storage indexes can be rebuilt from MariaDB.

```mermaid
flowchart LR
  APP[PHP-FPM app / realtime / workers] --> MXS[MaxScale<br/>read/write split, failover]
  MXS --> PRI[(MariaDB 11.8 primary<br/>database: iqskool)]
  PRI -- replication --> REP1[(Replica 1<br/>dashboards, reports, analytics)]
  PRI -- replication --> REP2[(Replica 2<br/>exports, backups)]
  PRI -- binlog archive + mariabackup --> S3B[(S3 backups<br/>cross-region copy)]
  APP --> RD[(Redis 7<br/>sessions, cache, queues, leaderboards)]
  APP --> OBJ[(Object storage S3/R2)]
  AIG[AI gateway - PHP] --> AIDB[(MariaDB 11.8<br/>database: iqskool_ai<br/>VECTOR index, prompts, evals)]
```

| Store | Role | Holds | Source of truth? |
|---|---|---|---|
| **MariaDB `iqskool`** | System of record | Accounts, tenants, consent, billing, curriculum, content, progress, competitions, games, EdNet, outbox, audit, analytics events | ✅ Yes |
| **MariaDB `iqskool_ai`** (separate instance on the AI subnet) | Retrieval for self-hosted AI | Curriculum chunks with `VECTOR` embeddings, prompt templates, eval results | Rebuildable from published content |
| **Redis 7** | Speed layer | Sessions, entitlement cache, rate limits, leaderboards, realtime room state, job queues | ❌ (leaderboards snapshotted to MariaDB) |
| **Object storage** | Files | Media, submissions, game logs, certificates, content packs, model weights, backups | ✅ for files (referenced from MariaDB) |

---

## 2. Design conventions

| Topic | Convention |
|---|---|
| **Engine and charset** | InnoDB; database default `utf8mb4` / `utf8mb4_unicode_ci` (case-insensitive, so emails and usernames compare without case) |
| **Primary keys** | `CHAR(36)` holding a lowercase **UUIDv7** generated in PHP (`uuid7()`, time-ordered, so indexes stay compact and sort by time). Plain `CHAR(36)` rather than MariaDB's `UUID` type so the same schema runs on MariaDB 10.4+ and MySQL 8.0.19+ (shared and cPanel hosting). Never expose auto-increment IDs |
| **Public IDs** | Prefixed strings in URLs and the API (`lrn_01J…`, `org_01J…`), mapped to the UUID |
| **Table names** | `<prefix>_<plural_noun>`, `snake_case`; one **prefix per module** (§3). A module's functions write only its own prefix |
| **Foreign keys** | Inside a module only. Across modules, IDs are plain `CHAR(36)` columns (no FK), so modules stay independent |
| **Tenancy** | Every tenant-scoped table has `org_id CHAR(36) NOT NULL` and is accessed only through the tenant-scoped helpers (§6) |
| **Time** | `DATETIME(3)` in **UTC**: every connection sets `time_zone = '+00:00'` (`db()`), so `DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3)` stores UTC (MariaDB doesn't allow `UTC_TIMESTAMP` in `ON UPDATE`). `created_at`, `updated_at` on every table. Learner time zone kept on the profile |
| **Money** | `amount_minor BIGINT` + `currency CHAR(3)`. ₦4,500.00 is stored as `450000` + `NGN`. Never floats |
| **Enums** | `VARCHAR(…)` + `CHECK (col IN (…))`. A list that will grow gets a **named** constraint (`CONSTRAINT chk_<table>_<column> CHECK …`); a migration widens it with `DROP CONSTRAINT` then `ADD CONSTRAINT` (MySQL keeps a column's old check when the column is restated, so `MODIFY … CHECK` is not enough) |
| **Flexible data** | `JSON` (MariaDB validates with `JSON_VALID`) only for genuinely flexible payloads; validated in PHP before writing. Defaults go in parentheses: `JSON NOT NULL DEFAULT ('[]')` (MySQL refuses a bare literal default on JSON and TEXT) |
| **Portability** | Every migration must run on MariaDB 10.4+ and MySQL 8.0.19+: no `UUID`/`INET6` types, no `ADD COLUMN IF NOT EXISTS` or `DROP … IF EXISTS` on columns, keys or constraints. Every connection sets one `sql_mode` (strict, without `ONLY_FULL_GROUP_BY`), so queries behave the same on both. CI migrates and smoke-tests on MySQL 8.4 too. Only the separate AI database needs MariaDB 11.7+ (`VECTOR`) |
| **Lists** | Join tables when the list is searched or joined (`cnt_item_skills`); `JSON` arrays only for display-only lists |
| **Concurrency** | `version INT` column for optimistic locking on contended rows (roadmaps, subscriptions, CBT sessions, appraisals) |
| **Partial uniqueness** | MariaDB has no partial indexes: use a generated column that is `NULL` when the row should not count, and a `UNIQUE` index over it |
| **Child PII** | Store birth **year + month**, not full date of birth. Phone numbers and verification data encrypted in PHP (libsodium) before storage, with a separate HMAC column for lookups |
| **Content versions** | Published content is immutable; rows reference `(content_id, version)` |
| **Events** | State changes other modules care about write a `sys_outbox` row **in the same transaction** |
| **SQL location** | All SQL in `includes/<subject>_functions.php`, PDO prepared statements with `?` placeholders only |

Every table below also has `created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3)` and `updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3)` unless shown otherwise; they are omitted for brevity.

---

## 3. Table prefix map

| Module | Prefix | Tables |
|---|---|---|
| Identity | `acc_` | `acc_users`, `acc_credentials`, `acc_oauth_identities`, `acc_learner_logins`, `acc_devices`, `acc_otp_challenges`, `acc_mfa_factors`, `acc_api_tokens` |
| Tenancy | `org_` | `org_organizations`, `org_memberships`, `org_invitations`, `org_join_codes`, `org_seat_allocations` |
| Profiles | `prf_` | `prf_learner_profiles`, `prf_curriculum_profiles`, `prf_guardian_links`, `prf_accessibility_settings`, `prf_wellbeing_settings` |
| Consent | `cns_` | `cns_policy_versions`, `cns_consents`, `cns_consent_events` |
| Catalogue | `cat_` | `cat_products`, `cat_prices`, `cat_regions`, `cat_tax_rates`, `cat_promotions` |
| Billing | `bil_` | `bil_customers`, `bil_subscriptions`, `bil_subscription_items`, `bil_invoices`, `bil_invoice_lines`, `bil_payments`, `bil_refunds`, `bil_provider_events`, `bil_entitlements`, `bil_ledger_entries`, `bil_group_plans`, `bil_group_plan_members`, `bil_group_plan_addons`, `bil_group_discounts`, `bil_transfer_accounts` (PL-080) |
| Curriculum | `cur_` | `cur_frameworks`, `cur_subjects`, `cur_skills`, `cur_skill_prerequisites`, `cur_skill_framework_map`, `cur_exam_specs`, `cur_topic_settings` (PL-081) |
| Content | `cnt_` | `cnt_lessons`, `cnt_lesson_versions`, `cnt_items`, `cnt_item_versions`, `cnt_item_skills`, `cnt_item_exam_tags`, `cnt_labs`, `cnt_media_assets`, `cnt_content_packs` |
| StudyMate | `sm_` | `sm_roadmaps`, `sm_roadmap_steps`, `sm_mastery_states`, `sm_practice_sessions`, `sm_attempts` (partitioned), `sm_srs_cards`, `sm_planner_items`, `sm_diary_entries`, `sm_capacity_items`, `sm_forum_posts` (My Studybox), `sm_final_rounds` (PL-080) |
| TechKids | `tk_` | `tk_courses`, `tk_tracks`, `tk_track_courses`, `tk_course_modules`, `tk_enrollments`, `tk_exercises`, `tk_lab_runs`, `tk_projects`, `tk_project_tasks`, `tk_submissions`, `tk_reviews`, `tk_portfolio_items`, `tk_certificates` |
| ExamPrep | `ep_` | `ep_exams`, `ep_mock_blueprints`, `ep_cbt_sessions`, `ep_cbt_responses`, `ep_score_predictions`, `ep_items`, `ep_mock_plans` (PL-081) |
| Olympiad | `ol_` | `ol_seasons`, `ol_contests`, `ol_contest_problems`, `ol_registrations`, `ol_submissions`, `ol_results`, `ol_teams`, `ol_integrity_flags` |
| MindGames | `mg_` | `mg_ratings`, `mg_games`, `mg_game_participants`, `mg_puzzles`, `mg_puzzle_attempts`, `mg_tournaments`, `mg_tournament_pairings`, `mg_quest_worlds`, `mg_quest_levels`, `mg_quest_progress`, `mg_word_lists` |
| EdNet | `en_` | `en_educator_profiles`, `en_appraisal_frameworks`, `en_appraisal_cycles`, `en_appraisals`, `en_observations`, `en_appraisal_evidence`, `en_development_goals`, `en_cpd_courses`, `en_cpd_enrollments`, `en_cpd_log`, `en_credential_definitions`, `en_credentials`, `en_resources`, `en_collections`, `en_communities`, `en_posts`, `en_mentorships`, `en_events`, `en_job_posts`, `en_applications`, `en_tutors`, `en_bookings`, `en_class_rates`, `en_class_bookings`, `en_payouts`, `en_lesson_plans`, `en_report_comments`, `en_time_saved_log` |
| Gamification | `gm_` | `gm_xp_ledger`, `gm_coin_ledger`, `gm_streaks`, `gm_badges`, `gm_learner_badges`, `gm_leagues`, `gm_league_members`, `gm_rules` |
| Classroom | `cls_` | `cls_classes`, `cls_class_members`, `cls_assignments`, `cls_assignment_results` |
| Notifications | `ntf_` | `ntf_templates`, `ntf_preferences`, `ntf_deliveries` (partitioned), `ntf_announcements` (top bar) |
| Safeguarding | `sg_` | `sg_reports`, `sg_cases`, `sg_case_actions`, `sg_blocks`, `sg_moderation_queue` |
| Resource Hub | `rs_` | `rs_categories`, `rs_items`, `rs_affiliate_partners`, `rs_affiliate_clicks`, `rs_affiliate_conversions`, `rs_library_items`, `rs_licence_keys`, `rs_reading_progress` |
| Support | `sup_` | `sup_tickets`, `sup_ticket_messages` |
| Marketing | `mkt_` | `mkt_newsletter_subscribers` (adults only, double opt-in; unconfirmed rows deleted after 30 days) |
| AI usage | `ai_` | `ai_conversations`, `ai_messages`, `ai_usage` (partitioned), `ai_feedback`, `ai_safety_events` |
| Analytics | `an_` | `an_learning_events` (partitioned), `an_daily_learner_activity`, `an_item_stats` |
| Audit | `aud_` | `aud_audit_log` (partitioned, insert-only) |
| Platform | `sys_` | `sys_outbox`, `sys_inbox_dedup`, `sys_idempotency_keys`, `sys_feature_switches`, `sys_jobs_failed`, `sys_migrations` |
| Q-fit Academy | `qf_` | `qf_events` (Event Hub: upcoming and archive), `qf_registrations` (club registrations for Akobo and UI; separate from accounts) |
| Dashboard layout | `ui_` | `ui_layout_settings` (right sidebar on or off per dashboard, PL-080) |
| Report sharing | `rpt_` | `rpt_share_links` (expiring read-only links to study, MindGames and Olympiad reports) |
| AI retrieval (`iqskool_ai` database) | `rag_` | `rag_chunks`, `rag_prompt_templates`, `rag_eval_runs` |

---

## 4. Entity-relationship overview

### 4.1 Identity, tenancy, profiles, consent

```mermaid
erDiagram
  USERS ||--o{ MEMBERSHIPS : has
  ORGANIZATIONS ||--o{ MEMBERSHIPS : has
  ORGANIZATIONS ||--o{ LEARNER_PROFILES : owns
  USERS ||--o{ GUARDIAN_LINKS : "guardian of"
  LEARNER_PROFILES ||--o{ GUARDIAN_LINKS : "cared for by"
  LEARNER_PROFILES ||--|| CURRICULUM_PROFILES : has
  LEARNER_PROFILES ||--o| LEARNER_LOGINS : "signs in with"
  GUARDIAN_LINKS ||--o{ CONSENTS : grants
  POLICY_VERSIONS ||--o{ CONSENTS : "accepted under"
  ORGANIZATIONS ||--o{ JOIN_CODES : issues
```

### 4.2 Catalogue, billing, entitlements

```mermaid
erDiagram
  PRODUCTS ||--o{ PRICES : "priced as"
  REGIONS ||--o{ PRICES : "scoped to"
  ORGANIZATIONS ||--|| CUSTOMERS : "billed as"
  CUSTOMERS ||--o{ SUBSCRIPTIONS : holds
  SUBSCRIPTIONS ||--o{ SUBSCRIPTION_ITEMS : contains
  PRICES ||--o{ SUBSCRIPTION_ITEMS : "charged at"
  SUBSCRIPTIONS ||--o{ INVOICES : bills
  INVOICES ||--o{ PAYMENTS : "paid by"
  SUBSCRIPTIONS ||--o{ ENTITLEMENTS : grants
```

### 4.3 Learning (curriculum, StudyMate, ExamPrep)

```mermaid
erDiagram
  FRAMEWORKS ||--o{ SKILL_FRAMEWORK_MAP : maps
  SKILLS ||--o{ SKILL_FRAMEWORK_MAP : "mapped by"
  SKILLS ||--o{ SKILL_PREREQUISITES : requires
  SKILLS ||--o{ ITEMS : "assessed by"
  SKILLS ||--o{ MASTERY_STATES : tracked
  LEARNER_PROFILES ||--o{ MASTERY_STATES : has
  LEARNER_PROFILES ||--o{ ROADMAPS : follows
  ROADMAPS ||--o{ ROADMAP_STEPS : contains
  PRACTICE_SESSIONS ||--o{ ATTEMPTS : records
  ITEMS ||--o{ ATTEMPTS : answered
  MOCK_BLUEPRINTS ||--o{ CBT_SESSIONS : instantiates
  CBT_SESSIONS ||--o{ CBT_RESPONSES : records
```

### 4.4 TechKids, Olympiad, MindGames

```mermaid
erDiagram
  COURSES ||--o{ COURSE_MODULES : has
  COURSES ||--o{ ENROLLMENTS : "taken via"
  COURSE_MODULES ||--o{ EXERCISES : has
  EXERCISES ||--o{ LAB_RUNS : "run as"
  PROJECTS ||--o{ PROJECT_TASKS : "kanban"
  PROJECTS ||--o{ SUBMISSIONS : submitted
  SUBMISSIONS ||--o{ REVIEWS : reviewed
  CONTESTS ||--o{ CONTEST_PROBLEMS : has
  CONTESTS ||--o{ REGISTRATIONS : has
  REGISTRATIONS ||--o{ CONTEST_SUBMISSIONS : makes
  GAMES ||--o{ GAME_PARTICIPANTS : has
  TOURNAMENTS ||--o{ TOURNAMENT_PAIRINGS : schedules
  TOURNAMENT_PAIRINGS ||--o| GAMES : "played as"
  QUEST_WORLDS ||--o{ QUEST_LEVELS : contains
```

### 4.5 EdNet (educators)

```mermaid
erDiagram
  EDUCATOR_PROFILES ||--o{ APPRAISALS : "appraised in"
  APPRAISAL_FRAMEWORKS ||--o{ APPRAISAL_CYCLES : "used by"
  APPRAISAL_CYCLES ||--o{ APPRAISALS : contains
  APPRAISALS ||--o{ OBSERVATIONS : has
  APPRAISALS ||--o{ APPRAISAL_EVIDENCE : has
  APPRAISALS ||--o{ DEVELOPMENT_GOALS : sets
  DEVELOPMENT_GOALS }o--o{ CPD_COURSES : "linked to"
  EDUCATOR_PROFILES ||--o{ CPD_ENROLLMENTS : takes
  CPD_COURSES ||--o{ CPD_ENROLLMENTS : has
  EDUCATOR_PROFILES ||--o{ CPD_LOG : records
  CREDENTIAL_DEFINITIONS ||--o{ CREDENTIALS : issues
  EDUCATOR_PROFILES ||--o{ CREDENTIALS : holds
  EDUCATOR_PROFILES ||--o{ RESOURCES : contributes
  COMMUNITIES ||--o{ POSTS : has
  EDUCATOR_PROFILES ||--o{ MENTORSHIPS : "mentor / mentee"
  EDUCATOR_PROFILES ||--o| TUTORS : "listed as"
  TUTORS ||--o{ BOOKINGS : receives
  EDUCATOR_PROFILES ||--o{ LESSON_PLANS : writes
```

---

## 5. Table definitions (MariaDB DDL)

> **Design intent, not the built schema.** The DDL below explains the design of each module, including tables still to be written. The columns, types and indexes **as built** are in the generated [data-dictionary.md](./data-dictionary.md) (`php scripts/db-docs.php`, checked in CI against a freshly migrated database). When the two differ, the migrations and the data dictionary win (efficiency-and-qa.md D-02).

These are the core tables of each module, written as they appear in `database/migrations/`. Column comments are kept short; `created_at` / `updated_at` are omitted (§2).

### 5.1 Identity (`acc_`)

```sql
CREATE TABLE acc_users (
  id               CHAR(36) PRIMARY KEY,
  email            VARCHAR(254) NULL UNIQUE,
  phone_enc        VARBINARY(255) NULL,                 -- libsodium-encrypted E.164 number
  phone_hash       BINARY(32) NULL UNIQUE,              -- HMAC for lookup
  display_name     VARCHAR(120) NOT NULL,
  locale           VARCHAR(10) NOT NULL DEFAULT 'en-NG',
  country          CHAR(2) NOT NULL,
  role_primary     VARCHAR(20) NOT NULL CHECK (role_primary IN ('guardian','teacher','school_admin','tutor','judge','creator','sponsor','staff')),
  status           VARCHAR(10) NOT NULL DEFAULT 'active' CHECK (status IN ('active','locked','deleted')),
  email_verified_at DATETIME(3) NULL
);

CREATE TABLE acc_credentials (
  user_id          CHAR(36) PRIMARY KEY,
  password_hash    VARCHAR(255) NULL,                   -- password_hash(..., PASSWORD_ARGON2ID)
  password_set_at  DATETIME(3) NULL,
  CONSTRAINT fk_cred_user FOREIGN KEY (user_id) REFERENCES acc_users(id) ON DELETE CASCADE
);

CREATE TABLE acc_learner_logins (                      -- learners under a guardian or school
  learner_id       CHAR(36) PRIMARY KEY,                    -- prf_learner_profiles.id
  org_id           CHAR(36) NOT NULL,
  method           VARCHAR(10) NOT NULL CHECK (method IN ('pin','picture','password','sso')),
  username         VARCHAR(60) NULL,                    -- 13+ only
  secret_hash      VARCHAR(255) NOT NULL,               -- Argon2id of PIN / picture sequence / password
  failed_attempts  SMALLINT NOT NULL DEFAULT 0,
  locked_until     DATETIME(3) NULL,
  UNIQUE KEY uq_learner_username (org_id, username)
);

CREATE TABLE acc_devices (
  id               CHAR(36) PRIMARY KEY,
  org_id           CHAR(36) NOT NULL,
  label            VARCHAR(80) NULL,
  trusted_by       CHAR(36) NOT NULL,                       -- guardian who trusted the device
  token_hash       BINARY(32) NOT NULL UNIQUE,          -- device cookie, hashed
  last_seen_at     DATETIME(3) NULL,
  revoked_at       DATETIME(3) NULL
);

CREATE TABLE acc_api_tokens (                          -- app and partner tokens (adults/orgs only)
  id               CHAR(36) PRIMARY KEY,
  owner_type       VARCHAR(10) NOT NULL CHECK (owner_type IN ('user','org','partner')),
  owner_id         CHAR(36) NOT NULL,
  prefix           CHAR(8) NOT NULL,                    -- shown to the user, e.g. iqs_ab12
  token_hash       BINARY(32) NOT NULL UNIQUE,
  scopes           JSON NOT NULL,                       -- ["roster:read","results:read"]
  expires_at       DATETIME(3) NOT NULL,
  last_used_at     DATETIME(3) NULL,
  revoked_at       DATETIME(3) NULL
);
```

Web sessions live in Redis (PHP session handler), not in MariaDB.

### 5.2 Tenancy and profiles (`org_`, `prf_`)

```sql
CREATE TABLE org_organizations (
  id               CHAR(36) PRIMARY KEY,
  type             VARCHAR(12) NOT NULL CHECK (type IN ('household','school','club','tutor_org')),
  name             VARCHAR(160) NOT NULL,
  country          CHAR(2) NOT NULL,
  region_code      VARCHAR(8) NOT NULL,                 -- price-book region: NG, GH, KE, UK, US
  currency         CHAR(3) NOT NULL,
  data_region      VARCHAR(20) NOT NULL DEFAULT 'eu-west-2',
  settings         JSON NOT NULL DEFAULT '{}'
);

CREATE TABLE org_memberships (
  org_id           CHAR(36) NOT NULL,
  user_id          CHAR(36) NOT NULL,
  role             VARCHAR(16) NOT NULL CHECK (role IN ('owner','guardian','teacher','school_admin','appraiser','tutor')),
  status           VARCHAR(10) NOT NULL DEFAULT 'active',
  PRIMARY KEY (org_id, user_id, role),
  KEY ix_member_user (user_id),
  CONSTRAINT fk_mem_org FOREIGN KEY (org_id) REFERENCES org_organizations(id) ON DELETE CASCADE
);

CREATE TABLE org_join_codes (
  code             VARCHAR(12) PRIMARY KEY,             -- e.g. QX7-4KD
  org_id           CHAR(36) NOT NULL,
  class_id         CHAR(36) NULL,                           -- cls_classes.id
  expires_at       DATETIME(3) NOT NULL,
  max_uses         INT NULL,
  uses             INT NOT NULL DEFAULT 0
);

CREATE TABLE prf_learner_profiles (
  id               CHAR(36) PRIMARY KEY,
  org_id           CHAR(36) NOT NULL,                       -- owning household or school
  display_name     VARCHAR(60) NOT NULL,                -- first name or nickname only
  birth_year       SMALLINT NOT NULL,
  birth_month      TINYINT NOT NULL CHECK (birth_month BETWEEN 1 AND 12),
  band             VARCHAR(8) NOT NULL CHECK (band IN ('little','junior','teen','senior')),  -- 5–7, 8–11, 12–14, 15–18
  band_override    VARCHAR(8) NULL,
  avatar_id        VARCHAR(40) NULL,
  languages        JSON NOT NULL DEFAULT '["en"]',
  timezone         VARCHAR(40) NOT NULL DEFAULT 'Africa/Lagos',
  status           VARCHAR(8) NOT NULL DEFAULT 'active' CHECK (status IN ('active','paused','erased')),
  KEY ix_learner_org (org_id)
);

CREATE TABLE prf_curriculum_profiles (
  learner_id       CHAR(36) PRIMARY KEY,
  framework_code   VARCHAR(20) NOT NULL,                -- NG-NERDC, UK-NC, KE-CBC
  class_level      VARCHAR(12) NOT NULL,                -- PRIMARY5, JSS2, Y7
  exam_targets     JSON NOT NULL DEFAULT '[]',          -- ["JAMB-UTME-2028","WASSCE"]
  subjects         JSON NOT NULL DEFAULT '[]',
  CONSTRAINT fk_cp_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
);

CREATE TABLE prf_guardian_links (
  guardian_user_id CHAR(36) NOT NULL,
  learner_id       CHAR(36) NOT NULL,
  relationship     VARCHAR(16) NOT NULL CHECK (relationship IN ('parent','legal_guardian','other')),
  is_primary       BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (guardian_user_id, learner_id),
  KEY ix_gl_learner (learner_id),
  CONSTRAINT fk_gl_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
);
```

### 5.3 Consent (`cns_`)

```sql
CREATE TABLE cns_policy_versions (
  id               CHAR(36) PRIMARY KEY,
  policy           VARCHAR(30) NOT NULL,                -- privacy, terms, ai_tutor, voice, portfolio_public
  version          VARCHAR(20) NOT NULL,
  jurisdiction     VARCHAR(8) NOT NULL,                 -- NG, UK, US, GLOBAL
  published_at     DATETIME(3) NOT NULL,
  UNIQUE KEY uq_policy (policy, version, jurisdiction)
);

CREATE TABLE cns_consents (
  id               CHAR(36) PRIMARY KEY,
  org_id           CHAR(36) NOT NULL,
  learner_id       CHAR(36) NOT NULL,
  guardian_user_id CHAR(36) NOT NULL,
  scope            VARCHAR(60) NOT NULL,                -- account, ai_tutor, voice_practice, school_share:<org>
  policy_version_id CHAR(36) NOT NULL,
  method           VARCHAR(20) NOT NULL CHECK (method IN ('card_check','otp_verified_phone','school_agent','id_check')),
  granted_at       DATETIME(3) NOT NULL,
  revoked_at       DATETIME(3) NULL,
  evidence_ref     VARCHAR(120) NULL,
  active_flag      TINYINT AS (IF(revoked_at IS NULL, 1, NULL)) VIRTUAL,   -- partial-unique trick
  UNIQUE KEY uq_consent_active (learner_id, scope, active_flag),
  CONSTRAINT fk_cns_policy FOREIGN KEY (policy_version_id) REFERENCES cns_policy_versions(id)
);
```

### 5.4 Catalogue and billing (`cat_`, `bil_`)

```sql
CREATE TABLE cat_products (
  id               CHAR(36) PRIMARY KEY,
  code             VARCHAR(60) NOT NULL UNIQUE,         -- plan.pro, plan.family, plan.school, entry.olympiad
  kind             VARCHAR(16) NOT NULL CHECK (kind IN ('plan','bulk_plan','seat_license','course_addon','event_entry')),
  tier             VARCHAR(8) NULL CHECK (tier IN ('free','pro','elite','genius')),
  max_learners     SMALLINT NULL,                       -- family = 2, family_plus = 5
  min_learners     SMALLINT NULL,                       -- family_plus = 3
  features         JSON NOT NULL                        -- entitlement template
);

CREATE TABLE cat_prices (
  id               CHAR(36) PRIMARY KEY,
  product_id       CHAR(36) NOT NULL,
  region_code      VARCHAR(8) NOT NULL,
  currency         CHAR(3) NOT NULL,
  amount_minor     BIGINT NOT NULL CHECK (amount_minor >= 0),
  billing_interval VARCHAR(10) NOT NULL CHECK (billing_interval IN ('month','term','year','one_time')),
  interval_count   SMALLINT NOT NULL DEFAULT 1,        -- 1, 6, 12
  unit             VARCHAR(12) NOT NULL DEFAULT 'account' CHECK (unit IN ('account','learner','educator')),
  discount_bps     INT NOT NULL DEFAULT 0,              -- 1000 = 10% (6 months), 2000 = 20% (12 months)
  active_from      DATETIME(3) NOT NULL,
  active_to        DATETIME(3) NULL,
  UNIQUE KEY uq_price (product_id, region_code, currency, billing_interval, interval_count, active_from),
  CONSTRAINT fk_price_product FOREIGN KEY (product_id) REFERENCES cat_products(id)
);
```

Seed rows for Nigeria (`region_code = 'NG'`, `currency = 'NGN'`, amounts in kobo):

| Product code | Unit | Interval | `amount_minor` | Price |
|---|---|---|---|---|
| `plan.pro` | learner | month | 450000 | ₦4,500 / month |
| `plan.elite` | learner | month | 650000 | ₦6,500 / month |
| `plan.genius` | learner | month | 900000 | ₦9,000 / month |
| `plan.*` | learner | 6 months, `discount_bps` 1000 | 6 × monthly − 10% | e.g. Pro ₦24,300 |
| `plan.*` | learner | 12 months, `discount_bps` 2000 | 12 × monthly − 20% | e.g. Pro ₦43,200 |
| `bulk.family` (2 children) | account | month | 750000 | ₦7,500 / month |
| `bulk.family_plus` (3–5 children) | account | month | 1250000 | ₦12,500 / month |
| `bulk.teacher_pro` | educator | month | 500000 | ₦5,000 / month |
| `seat.school` | learner | year | 350000 | ₦3,500 / learner / year |

```sql
CREATE TABLE bil_subscriptions (
  id               CHAR(36) PRIMARY KEY,
  org_id           CHAR(36) NOT NULL,
  status           VARCHAR(10) NOT NULL CHECK (status IN ('trialing','active','past_due','grace','canceled','expired')),
  provider         VARCHAR(12) NOT NULL CHECK (provider IN ('paystack','flutterwave','stripe','invoice','play_store')),
  provider_ref     VARCHAR(100) NULL,
  current_period_start DATETIME(3) NOT NULL,
  current_period_end   DATETIME(3) NOT NULL,
  cancel_at_period_end BOOLEAN NOT NULL DEFAULT FALSE,
  version          INT NOT NULL DEFAULT 1,
  KEY ix_sub_org (org_id, status)
);

CREATE TABLE bil_subscription_items (
  id               CHAR(36) PRIMARY KEY,
  subscription_id  CHAR(36) NOT NULL,
  price_id         CHAR(36) NOT NULL,
  quantity         INT NOT NULL DEFAULT 1,              -- seats / learners
  learner_id       CHAR(36) NULL,                           -- set for per-learner plans
  CONSTRAINT fk_si_sub FOREIGN KEY (subscription_id) REFERENCES bil_subscriptions(id) ON DELETE CASCADE
);

CREATE TABLE bil_payments (
  id               CHAR(36) PRIMARY KEY,
  org_id           CHAR(36) NOT NULL,
  invoice_id       CHAR(36) NULL,
  provider         VARCHAR(12) NOT NULL,
  provider_ref     VARCHAR(100) NOT NULL,
  method           VARCHAR(16) NULL,                    -- card, bank_transfer, ussd, mobile_money
  amount_minor     BIGINT NOT NULL,
  currency         CHAR(3) NOT NULL,
  status           VARCHAR(10) NOT NULL CHECK (status IN ('pending','succeeded','failed','refunded','disputed')),
  UNIQUE KEY uq_payment_ref (provider, provider_ref)
);

CREATE TABLE bil_provider_events (                     -- raw webhooks, stored before processing
  id               CHAR(36) PRIMARY KEY,
  provider         VARCHAR(12) NOT NULL,
  provider_event_id VARCHAR(100) NOT NULL,
  payload          JSON NOT NULL,
  received_at      DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  processed_at     DATETIME(3) NULL,
  UNIQUE KEY uq_provider_event (provider, provider_event_id)
);

CREATE TABLE bil_ledger_entries (                      -- double-entry: every movement has balancing rows
  id               CHAR(36) PRIMARY KEY,
  txn_id           CHAR(36) NOT NULL,                       -- groups the balancing rows
  account          VARCHAR(40) NOT NULL,                -- cash:paystack, revenue:subscriptions, liability:deferred, refunds
  org_id           CHAR(36) NULL,
  amount_minor     BIGINT NOT NULL,                     -- positive debit, negative credit; SUM per txn_id = 0
  currency         CHAR(3) NOT NULL,
  source_type      VARCHAR(20) NOT NULL,
  source_id        CHAR(36) NOT NULL,
  KEY ix_ledger_txn (txn_id)
);

CREATE TABLE bil_entitlements (
  id               CHAR(36) PRIMARY KEY,
  org_id           CHAR(36) NOT NULL,
  learner_id       CHAR(36) NULL,                           -- NULL = all learners in org
  educator_id      CHAR(36) NULL,                           -- Teacher Pro
  feature          VARCHAR(80) NOT NULL,                -- studymate.subjects:all, techkids.tier:elite, ai.tutor, ednet.pro
  limits           JSON NOT NULL DEFAULT '{}',          -- {"ai_messages_per_day":40}
  source           VARCHAR(60) NOT NULL,
  starts_at        DATETIME(3) NOT NULL,
  expires_at       DATETIME(3) NULL,
  KEY ix_ent_lookup (org_id, feature, expires_at)
);
```

### 5.5 Curriculum and content (`cur_`, `cnt_`)

```sql
CREATE TABLE cur_skills (
  id               CHAR(36) PRIMARY KEY,
  code             VARCHAR(80) NOT NULL UNIQUE,         -- MATH.ALG.LINEAR_EQ.ONE_VAR
  subject          VARCHAR(20) NOT NULL,
  title            JSON NOT NULL,                       -- {"en":"Solve linear equations","yo":"..."}
  band             VARCHAR(8) NOT NULL,
  difficulty       FLOAT NULL
);

CREATE TABLE cur_skill_prerequisites (
  skill_id         CHAR(36) NOT NULL,
  prerequisite_id  CHAR(36) NOT NULL,
  PRIMARY KEY (skill_id, prerequisite_id),
  CHECK (skill_id <> prerequisite_id),
  CONSTRAINT fk_pre_a FOREIGN KEY (skill_id) REFERENCES cur_skills(id),
  CONSTRAINT fk_pre_b FOREIGN KEY (prerequisite_id) REFERENCES cur_skills(id)
);

CREATE TABLE cur_skill_framework_map (
  skill_id         CHAR(36) NOT NULL,
  framework_code   VARCHAR(20) NOT NULL,
  class_level      VARCHAR(12) NOT NULL,
  term             TINYINT NULL,
  external_ref     VARCHAR(60) NULL,
  PRIMARY KEY (skill_id, framework_code, class_level),
  CONSTRAINT fk_sfm_skill FOREIGN KEY (skill_id) REFERENCES cur_skills(id)
);

CREATE TABLE cnt_items (
  id               CHAR(36) PRIMARY KEY,
  current_version  INT NOT NULL,
  type             VARCHAR(14) NOT NULL CHECK (type IN ('mcq','multi_select','numeric','short_text','ordering','matching','code','essay')),
  band             VARCHAR(8) NOT NULL,
  source           VARCHAR(80) NOT NULL,                -- original, licensed:<publisher>, past:<exam>:<year>
  licence          VARCHAR(40) NOT NULL,
  status           VARCHAR(10) NOT NULL CHECK (status IN ('draft','review','published','retired')),
  KEY ix_item_status (status, band)
);

CREATE TABLE cnt_item_versions (
  item_id          CHAR(36) NOT NULL,
  version          INT NOT NULL,
  body             JSON NOT NULL,                       -- stem, options, media refs
  answer_key       JSON NOT NULL,                       -- never sent to clients during assessments
  solution         JSON NULL,
  irt_a FLOAT NULL, irt_b FLOAT NULL, irt_c FLOAT NULL,
  PRIMARY KEY (item_id, version),
  CONSTRAINT fk_iv_item FOREIGN KEY (item_id) REFERENCES cnt_items(id)
);

CREATE TABLE cnt_item_skills (item_id CHAR(36) NOT NULL, skill_id CHAR(36) NOT NULL, PRIMARY KEY (item_id, skill_id), KEY ix_is_skill (skill_id, item_id));
CREATE TABLE cnt_item_exam_tags (item_id CHAR(36) NOT NULL, exam_tag VARCHAR(40) NOT NULL, PRIMARY KEY (item_id, exam_tag), KEY ix_iet_tag (exam_tag, item_id));

CREATE TABLE cnt_lessons (
  id               CHAR(36) PRIMARY KEY,
  current_version  INT NOT NULL,
  title            VARCHAR(200) NOT NULL,
  subject          VARCHAR(20) NOT NULL,
  band             VARCHAR(8) NOT NULL,
  status           VARCHAR(10) NOT NULL,
  FULLTEXT KEY ft_lesson_title (title)
);
```

### 5.6 StudyMate (`sm_`)

```sql
CREATE TABLE sm_topic_progress (                       -- migration 185: drives the learner dashboard now
  learner_id CHAR(36), org_id CHAR(36), level_code VARCHAR(20), subject_code VARCHAR(40), topic_code VARCHAR(60),
  lesson_done_at DATETIME(3) NULL, attempts SMALLINT, best_pct TINYINT NULL, last_pct TINYINT NULL,
  mastered_at DATETIME(3) NULL,                         -- first practice set scoring >= 80%
  PRIMARY KEY (learner_id, level_code, subject_code, topic_code)
);

CREATE TABLE sm_quiz_results (                         -- migration 238: end-of-topic quiz (8 questions, no hints)
  learner_id CHAR(36), level_code VARCHAR(20), subject_code VARCHAR(40), topic_code VARCHAR(60), org_id CHAR(36),
  attempts SMALLINT UNSIGNED, best_pct TINYINT UNSIGNED, last_pct TINYINT UNSIGNED,
  passed_at DATETIME(3) NULL,                           -- first attempt scoring >= 80%
  PRIMARY KEY (learner_id, level_code, subject_code, topic_code)
);

CREATE TABLE sm_mastery_states (
  org_id           CHAR(36) NOT NULL,
  learner_id       CHAR(36) NOT NULL,
  skill_id         CHAR(36) NOT NULL,
  p_mastery        FLOAT NOT NULL DEFAULT 0.1,          -- BKT probability
  attempts         INT NOT NULL DEFAULT 0,
  correct          INT NOT NULL DEFAULT 0,
  last_attempt_at  DATETIME(3) NULL,
  next_review_at   DATETIME(3) NULL,                    -- spaced repetition
  PRIMARY KEY (learner_id, skill_id),
  KEY ix_ms_review (learner_id, next_review_at)
);

CREATE TABLE sm_roadmaps (
  id               CHAR(36) PRIMARY KEY,
  org_id           CHAR(36) NOT NULL,
  learner_id       CHAR(36) NOT NULL,
  goal             JSON NOT NULL,                       -- {"type":"term","subject":"MATH","ends":"2027-03-31"}
  status           VARCHAR(10) NOT NULL DEFAULT 'active',
  assigned_by      CHAR(36) NULL,
  version          INT NOT NULL DEFAULT 1,
  KEY ix_rm_learner (learner_id, status)
);

CREATE TABLE sm_roadmap_steps (
  roadmap_id       CHAR(36) NOT NULL,
  position         INT NOT NULL,
  kind             VARCHAR(10) NOT NULL CHECK (kind IN ('lesson','practice','lab','quiz','quest')),
  ref_id           CHAR(36) NOT NULL,
  skill_id         CHAR(36) NULL,
  status           VARCHAR(12) NOT NULL DEFAULT 'todo' CHECK (status IN ('todo','in_progress','done','skipped')),
  due_on           DATE NULL,
  PRIMARY KEY (roadmap_id, position),
  CONSTRAINT fk_rs_rm FOREIGN KEY (roadmap_id) REFERENCES sm_roadmaps(id) ON DELETE CASCADE
);

-- High volume: monthly range partitions (no foreign keys on partitioned tables in InnoDB)
CREATE TABLE sm_attempts (
  id               CHAR(36) NOT NULL,
  created_at       DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  org_id           CHAR(36) NOT NULL,
  learner_id       CHAR(36) NOT NULL,
  item_id          CHAR(36) NOT NULL,
  item_version     INT NOT NULL,
  session_id       CHAR(36) NULL,
  client_id        VARCHAR(40) NULL,                    -- offline-sync dedupe key
  context          VARCHAR(12) NOT NULL CHECK (context IN ('practice','review','diagnostic','quest','assignment')),
  response         JSON NOT NULL,
  is_correct       BOOLEAN NULL,
  score            FLOAT NULL,
  hints_used       TINYINT NOT NULL DEFAULT 0,
  duration_ms      INT NULL,
  client_ts        DATETIME(3) NULL,
  PRIMARY KEY (id, created_at),
  KEY ix_att_learner (learner_id, created_at),
  KEY ix_att_client (learner_id, client_id)
) PARTITION BY RANGE COLUMNS (created_at) (
  PARTITION p2026_12 VALUES LESS THAN ('2027-01-01'),
  PARTITION p2027_01 VALUES LESS THAN ('2027-02-01'),
  PARTITION pmax     VALUES LESS THAN (MAXVALUE)
);
```

### 5.7 TechKids (`tk_`)

```sql
CREATE TABLE tk_courses (
  id               CHAR(36) PRIMARY KEY,
  slug             VARCHAR(80) NOT NULL UNIQUE,
  title            JSON NOT NULL,
  tier             VARCHAR(8) NOT NULL CHECK (tier IN ('free','pro','elite','genius')),   -- included in the matching plan
  min_age          TINYINT NOT NULL,
  max_age          TINYINT NOT NULL DEFAULT 18,
  duration_weeks   TINYINT NULL,
  photo_url        VARCHAR(255) NOT NULL DEFAULT '',   -- migration 240: self-hosted /assets/img/courses/<track>.jpg ('' = first track's photo)
  status           VARCHAR(10) NOT NULL DEFAULT 'published'
);

CREATE TABLE tk_tracks (                               -- migration 239: the client's 24 skill tracks, in order
  code             VARCHAR(40) PRIMARY KEY,
  title            VARCHAR(120) NOT NULL,
  photo_url        VARCHAR(255) NOT NULL DEFAULT '',
  status           VARCHAR(10) NOT NULL DEFAULT 'live' CHECK (status IN ('live','coming','retired')),   -- coming = no course yet
  sort_order       SMALLINT NOT NULL DEFAULT 0
);

CREATE TABLE tk_track_courses (                        -- migration 239: which courses teach each track (a course can be in several)
  track_code       VARCHAR(40) NOT NULL REFERENCES tk_tracks(code),
  course_slug      VARCHAR(80) NOT NULL REFERENCES tk_courses(slug),
  sort_order       SMALLINT NOT NULL DEFAULT 0,
  PRIMARY KEY (track_code, course_slug)
);

CREATE TABLE tk_enrollments (                          -- migration 074 (written 2026-11-18)
  org_id           CHAR(36) NOT NULL,
  learner_id       CHAR(36) NOT NULL,
  course_id        CHAR(36) NOT NULL,
  status           VARCHAR(10) NOT NULL CHECK (status IN ('active','completed','paused','dropped')),
  progress_pct     FLOAT NOT NULL DEFAULT 0,
  completed_modules JSON NOT NULL,                      -- {"index": {"score", "at"}}; 2 of 3 quiz questions passes a module
  completed_at     DATETIME(3) NULL,
  PRIMARY KEY (learner_id, course_id),
  CONSTRAINT fk_te_course FOREIGN KEY (course_id) REFERENCES tk_courses(id)
);

CREATE TABLE tk_lab_runs (
  id               CHAR(36) PRIMARY KEY,
  org_id           CHAR(36) NOT NULL,
  learner_id       CHAR(36) NOT NULL,
  exercise_id      CHAR(36) NOT NULL,
  runtime          VARCHAR(24) NOT NULL,                -- pyodide, iframe, runner:python3.12
  code_ref         VARCHAR(255) NOT NULL,               -- object storage key
  tests_passed     INT NULL, tests_total INT NULL,
  verdict          VARCHAR(8) NULL CHECK (verdict IN ('pass','fail','error','timeout','memory')),
  graded           BOOLEAN NOT NULL DEFAULT FALSE,
  KEY ix_run_learner (learner_id, exercise_id)
);

CREATE TABLE tk_projects (
  id               CHAR(36) PRIMARY KEY,
  org_id           CHAR(36) NOT NULL,
  learner_id       CHAR(36) NOT NULL,
  course_id        CHAR(36) NOT NULL,
  title            VARCHAR(160) NOT NULL,
  status           VARCHAR(8) NOT NULL CHECK (status IN ('todo','doing','review','done')),
  version          INT NOT NULL DEFAULT 1
);

CREATE TABLE tk_project_tasks (
  id               CHAR(36) PRIMARY KEY,
  project_id       CHAR(36) NOT NULL,
  column_key       VARCHAR(8) NOT NULL CHECK (column_key IN ('todo','doing','review','done')),
  position         INT NOT NULL,
  title            VARCHAR(160) NOT NULL,
  CONSTRAINT fk_pt_project FOREIGN KEY (project_id) REFERENCES tk_projects(id) ON DELETE CASCADE
);

CREATE TABLE tk_portfolio_items (
  id               CHAR(36) PRIMARY KEY,
  org_id           CHAR(36) NOT NULL,
  learner_id       CHAR(36) NOT NULL,
  kind             VARCHAR(16) NOT NULL,                -- project, certificate, badge, game_replay
  ref_id           CHAR(36) NOT NULL,
  visibility       VARCHAR(10) NOT NULL DEFAULT 'private' CHECK (visibility IN ('private','guardians','class','public')),
  approved_by      CHAR(36) NULL                            -- guardian approval required for public
);
```

### 5.8 ExamPrep (`ep_`)

```sql
CREATE TABLE ep_mock_blueprints (
  id               CHAR(36) PRIMARY KEY,
  exam_code        VARCHAR(20) NOT NULL,                -- JAMB-UTME, WASSCE, NECO, BECE, NCEE, GCSE
  title            VARCHAR(160) NOT NULL,
  sections         JSON NOT NULL,
  duration_sec     INT NOT NULL,
  rules            JSON NOT NULL
);

CREATE TABLE ep_cbt_sessions (
  id               CHAR(36) PRIMARY KEY,
  org_id           CHAR(36) NOT NULL,
  learner_id       CHAR(36) NOT NULL,
  blueprint_id     CHAR(36) NOT NULL,
  item_order       JSON NOT NULL,                       -- frozen at start
  state            VARCHAR(12) NOT NULL CHECK (state IN ('scheduled','in_progress','submitted','graded','voided')),
  started_at       DATETIME(3) NULL,
  deadline_at      DATETIME(3) NULL,                    -- server-authoritative timer
  submitted_at     DATETIME(3) NULL,
  score            JSON NULL,
  version          INT NOT NULL DEFAULT 1,
  KEY ix_cbt_learner (learner_id, state),
  CONSTRAINT fk_cbt_bp FOREIGN KEY (blueprint_id) REFERENCES ep_mock_blueprints(id)
);

CREATE TABLE ep_cbt_responses (
  session_id       CHAR(36) NOT NULL,
  item_id          CHAR(36) NOT NULL,
  response         JSON NULL,
  flagged          BOOLEAN NOT NULL DEFAULT FALSE,
  answered_at      DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (session_id, item_id),
  CONSTRAINT fk_resp_session FOREIGN KEY (session_id) REFERENCES ep_cbt_sessions(id) ON DELETE CASCADE
);
```

### 5.9 Olympiad (`ol_`)

```sql
CREATE TABLE ol_contests (
  id               CHAR(36) PRIMARY KEY,
  season_id        CHAR(36) NULL,
  kind             VARCHAR(10) NOT NULL CHECK (kind IN ('daily','weekly','monthly','qualifier','final')),
  subject          VARCHAR(12) NOT NULL,                -- MATH, SCIENCE, INFORMATICS, LANGUAGE, CHESS
  division         VARCHAR(12) NOT NULL,                -- age band / class group
  region_scope     VARCHAR(12) NOT NULL,                -- NG-LA, NG, AFRICA, DIASPORA, GLOBAL
  starts_at        DATETIME(3) NOT NULL,
  ends_at          DATETIME(3) NOT NULL,
  entry_fee_minor  BIGINT NOT NULL DEFAULT 0,
  rules            JSON NOT NULL,
  status           VARCHAR(10) NOT NULL DEFAULT 'scheduled'
);

CREATE TABLE ol_registrations (
  contest_id       CHAR(36) NOT NULL,
  learner_id       CHAR(36) NOT NULL,
  org_id           CHAR(36) NOT NULL,
  team_id          CHAR(36) NULL,
  school_org_id    CHAR(36) NULL,
  status           VARCHAR(12) NOT NULL DEFAULT 'registered',
  PRIMARY KEY (contest_id, learner_id),
  CONSTRAINT fk_reg_contest FOREIGN KEY (contest_id) REFERENCES ol_contests(id)
);

CREATE TABLE ol_results (
  contest_id       CHAR(36) NOT NULL,
  learner_id       CHAR(36) NOT NULL,
  score            FLOAT NOT NULL,
  penalty_sec      INT NOT NULL DEFAULT 0,
  rank_position    INT NULL,
  rating_before    FLOAT NULL, rating_after FLOAT NULL,
  certificate_code VARCHAR(20) NULL UNIQUE,
  PRIMARY KEY (contest_id, learner_id)
);

CREATE TABLE ol_integrity_flags (
  id               CHAR(36) PRIMARY KEY,
  contest_id       CHAR(36) NOT NULL,
  learner_id       CHAR(36) NOT NULL,
  signal           VARCHAR(16) NOT NULL,                -- tab_switch, paste, timing, similarity
  severity         TINYINT NOT NULL,
  details          JSON NULL,
  reviewed_by      CHAR(36) NULL,
  outcome          VARCHAR(14) NULL CHECK (outcome IN ('cleared','warning','disqualified'))
);
```

### 5.10 MindGames (`mg_`)

```sql
CREATE TABLE mg_ratings (
  learner_id       CHAR(36) NOT NULL,
  pool             VARCHAR(20) NOT NULL,                -- chess:rapid, words, qmaths:duel
  rating           FLOAT NOT NULL DEFAULT 1200,
  rd               FLOAT NOT NULL DEFAULT 350,          -- Glicko-2
  volatility       FLOAT NOT NULL DEFAULT 0.06,
  games            INT NOT NULL DEFAULT 0,
  PRIMARY KEY (learner_id, pool),
  KEY ix_rating_pool (pool, rating)
);

CREATE TABLE mg_games (
  id               CHAR(36) PRIMARY KEY,
  title            VARCHAR(8) NOT NULL CHECK (title IN ('chess','words','qcode','qmaths','qlang')),
  mode             VARCHAR(12) NOT NULL,                -- vs_ai, casual, rated, tournament, daily
  time_control     VARCHAR(12) NULL,
  tournament_id    CHAR(36) NULL,
  result           VARCHAR(20) NULL,
  log_ref          VARCHAR(255) NOT NULL,               -- PGN / move log in object storage
  started_at       DATETIME(3) NOT NULL,
  finished_at      DATETIME(3) NULL
);

CREATE TABLE mg_game_participants (
  game_id          CHAR(36) NOT NULL,
  seat             TINYINT NOT NULL,
  learner_id       CHAR(36) NULL,                           -- NULL for AI opponent
  ai_level         TINYINT NULL,
  score            FLOAT NULL,
  rating_delta     FLOAT NULL,
  PRIMARY KEY (game_id, seat),
  KEY ix_gp_learner (learner_id),
  CONSTRAINT fk_gp_game FOREIGN KEY (game_id) REFERENCES mg_games(id) ON DELETE CASCADE
);

CREATE TABLE mg_quest_levels (
  id               CHAR(36) PRIMARY KEY,
  world_id         CHAR(36) NOT NULL,
  game             VARCHAR(8) NOT NULL CHECK (game IN ('qcode','qmaths','qlang')),
  position         INT NOT NULL,
  config           JSON NOT NULL,
  skill_ids        JSON NOT NULL DEFAULT '[]'
);

CREATE TABLE mg_quest_progress (
  learner_id       CHAR(36) NOT NULL,
  level_id         CHAR(36) NOT NULL,
  org_id           CHAR(36) NOT NULL,
  stars            TINYINT NOT NULL DEFAULT 0,
  best_solution_ref VARCHAR(255) NULL,
  completed_at     DATETIME(3) NULL,
  PRIMARY KEY (learner_id, level_id),
  CONSTRAINT fk_qp_level FOREIGN KEY (level_id) REFERENCES mg_quest_levels(id)
);
```

### 5.11 EdNet (`en_`)

Adult educator data only. Appraisal tables belong to the **school tenant** (`org_id`); CPD records, credentials and portfolio belong to the **educator** and stay with them when they change schools.

```sql
-- eTutor (migrations 203–211): an educator's own students and live classes (CLIENT_REQUIREMENTS.md FR-EN-15–17)
CREATE TABLE en_etutor_links (id CHAR(36) PRIMARY KEY, educator_user_id CHAR(36), code CHAR(10) UNIQUE,   -- /etutor/join?code=…
  label, plan_code NULL, offer_id NULL, max_uses NULL, uses INT, expires_at NULL, active TINYINT(1));
CREATE TABLE en_etutor_referrals (user_id CHAR(36) PRIMARY KEY, link_id CHAR(36), educator_user_id CHAR(36));  -- first link wins
CREATE TABLE en_etutor_students (educator_user_id CHAR(36), learner_id CHAR(36), link_id NULL, joined_by_user_id CHAR(36),
  status VARCHAR(10), PRIMARY KEY (educator_user_id, learner_id));   -- active gives the educator the 'tutor' relation (authz)
CREATE TABLE en_etutor_offers (id CHAR(36) PRIMARY KEY, educator_user_id CHAR(36), title, subject, level_code, description NULL,
  lessons_per_month TINYINT, lesson_minutes SMALLINT, monthly_price_minor BIGINT, max_students SMALLINT, room_url NULL,
  status VARCHAR(10));                                  -- draft, open, closed
CREATE TABLE en_etutor_subscriptions (id CHAR(36) PRIMARY KEY, offer_id CHAR(36), educator_user_id CHAR(36), learner_id CHAR(36),
  payer_user_id CHAR(36), org_id NULL, months TINYINT, lessons_per_month TINYINT, monthly_price_minor, total_minor,
  platform_fee_bps INT, status VARCHAR(16), invoice_id NULL, starts_on DATE NULL, ends_on DATE NULL);  -- pending_payment, active, ended, cancelled
CREATE TABLE en_etutor_lessons (id CHAR(36) PRIMARY KEY, offer_id CHAR(36), educator_user_id CHAR(36), starts_at DATETIME(3), minutes,
  topic, room_url NULL, status VARCHAR(10), started_at NULL, ended_at NULL, notes NULL, homework NULL, cancel_reason NULL);  -- scheduled, live, completed, cancelled
CREATE TABLE en_etutor_attendance (lesson_id CHAR(36), learner_id CHAR(36), status NULL, joined_at NULL, PRIMARY KEY (lesson_id, learner_id));  -- present, late, absent
-- bil_invoice_lines.item_type gains 'etutoring' (210); en_payouts.source_type gains 'etutoring' and 'referral' (211)
-- bil_invoice_lines.item_type gains 'techkids' (245): a TechKids course add-on, item_ref = course slug, term_months NULL;
--   paid → bil_entitlements feature 'techkids:<slug>', source 'purchase', expires_at NULL (kept for good)

CREATE TABLE en_tutor_sessions (                       -- migration 186: live sessions inside an active en_bookings row
  id CHAR(36) PRIMARY KEY, booking_id CHAR(36), tutor_user_id CHAR(36), learner_id CHAR(36),
  starts_at DATETIME(3),                                -- UTC; entered and shown in Africa/Lagos
  minutes SMALLINT, topic VARCHAR(160), meeting_link VARCHAR(300) NULL,
  status VARCHAR(12),                                   -- scheduled, completed, cancelled, missed
  tutor_notes, homework, cancelled_by, cancel_reason,
  rating TINYINT NULL, review VARCHAR(500) NULL, rated_by CHAR(36) NULL   -- guardian, once, after completion
);

CREATE TABLE en_educator_profiles (
  id               CHAR(36) PRIMARY KEY,                    -- = acc_users.id
  headline         VARCHAR(160) NULL,
  subjects         JSON NOT NULL DEFAULT '[]',
  levels           JSON NOT NULL DEFAULT '[]',
  country          CHAR(2) NOT NULL,
  state_region     VARCHAR(60) NULL,
  registration_no_enc VARBINARY(255) NULL,              -- teaching council number, encrypted
  verification     VARCHAR(20) NOT NULL DEFAULT 'none' CHECK (verification IN ('none','id_verified','credential_verified','background_checked')),
  visibility       VARCHAR(8) NOT NULL DEFAULT 'private' CHECK (visibility IN ('private','network','public'))
);

CREATE TABLE en_appraisal_frameworks (
  id CHAR(36) PRIMARY KEY, org_id CHAR(36) NULL, name VARCHAR(160) NOT NULL, version INT NOT NULL,
  standards JSON NOT NULL,                              -- domains → indicators → rubric levels
  UNIQUE KEY uq_fw (org_id, name, version)
);

CREATE TABLE en_appraisal_cycles (
  id CHAR(36) PRIMARY KEY, org_id CHAR(36) NOT NULL, framework_id CHAR(36) NOT NULL, name VARCHAR(160) NOT NULL,
  opens_on DATE NOT NULL, closes_on DATE NOT NULL, settings JSON NOT NULL,
  status VARCHAR(12) NOT NULL CHECK (status IN ('draft','open','moderation','closed')),
  CONSTRAINT fk_cy_fw FOREIGN KEY (framework_id) REFERENCES en_appraisal_frameworks(id)
);

CREATE TABLE en_appraisals (
  id CHAR(36) PRIMARY KEY, org_id CHAR(36) NOT NULL, cycle_id CHAR(36) NOT NULL, educator_id CHAR(36) NOT NULL, appraiser_id CHAR(36) NOT NULL,
  status VARCHAR(16) NOT NULL CHECK (status IN ('not_started','self_review','observation','manager_review','moderation','signed_off','appealed')),
  ratings JSON NULL,                                    -- entered by humans only; AI never writes here
  summary TEXT NULL, educator_comment TEXT NULL, signed_off_at DATETIME(3) NULL, version INT NOT NULL DEFAULT 1,
  UNIQUE KEY uq_appraisal (cycle_id, educator_id),
  CONSTRAINT fk_ap_cycle FOREIGN KEY (cycle_id) REFERENCES en_appraisal_cycles(id)
);

CREATE TABLE en_observations (
  id CHAR(36) PRIMARY KEY, org_id CHAR(36) NOT NULL, appraisal_id CHAR(36) NOT NULL, observer_id CHAR(36) NOT NULL,
  observed_at DATETIME(3) NOT NULL, class_ref VARCHAR(60) NULL, scores JSON NOT NULL, notes TEXT NULL,
  captured_offline BOOLEAN NOT NULL DEFAULT FALSE,
  CONSTRAINT fk_ob_ap FOREIGN KEY (appraisal_id) REFERENCES en_appraisals(id) ON DELETE CASCADE
);

CREATE TABLE en_appraisal_evidence (
  id CHAR(36) PRIMARY KEY, org_id CHAR(36) NOT NULL, appraisal_id CHAR(36) NOT NULL,
  kind VARCHAR(16) NOT NULL CHECK (kind IN ('lesson_plan','learner_work','cpd_record','credential','class_outcomes','survey_summary','other')),
  ref VARCHAR(255) NOT NULL, added_by CHAR(36) NOT NULL,
  CONSTRAINT fk_ev_ap FOREIGN KEY (appraisal_id) REFERENCES en_appraisals(id) ON DELETE CASCADE
);

CREATE TABLE en_development_goals (
  id CHAR(36) PRIMARY KEY, org_id CHAR(36) NULL, educator_id CHAR(36) NOT NULL, appraisal_id CHAR(36) NULL, title VARCHAR(200) NOT NULL,
  linked_course_ids JSON NOT NULL DEFAULT '[]', due_on DATE NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'open' CHECK (status IN ('open','in_progress','achieved','dropped'))
);

CREATE TABLE en_cpd_courses (
  id CHAR(36) PRIMARY KEY, slug VARCHAR(80) NOT NULL UNIQUE, title JSON NOT NULL, category VARCHAR(30) NOT NULL,
  format VARCHAR(10) NOT NULL CHECK (format IN ('self_paced','cohort')), cpd_hours DECIMAL(5,2) NOT NULL,
  accreditation JSON NULL, product_code VARCHAR(60) NULL, status VARCHAR(10) NOT NULL DEFAULT 'draft'
);

CREATE TABLE en_cpd_enrollments (
  educator_id CHAR(36) NOT NULL, course_id CHAR(36) NOT NULL, org_id CHAR(36) NULL, cohort_id CHAR(36) NULL,
  progress_pct FLOAT NOT NULL DEFAULT 0, status VARCHAR(10) NOT NULL CHECK (status IN ('active','completed','withdrawn')),
  completed_at DATETIME(3) NULL, PRIMARY KEY (educator_id, course_id),
  CONSTRAINT fk_ce_course FOREIGN KEY (course_id) REFERENCES en_cpd_courses(id)
);

CREATE TABLE en_cpd_log (
  id CHAR(36) PRIMARY KEY, educator_id CHAR(36) NOT NULL,
  source VARCHAR(16) NOT NULL CHECK (source IN ('iqskool_course','webinar','mentoring','external')),
  ref_id CHAR(36) NULL, hours DECIMAL(5,2) NOT NULL, evidence_ref VARCHAR(255) NULL, occurred_on DATE NOT NULL,
  KEY ix_cpd_educator (educator_id, occurred_on)
);

CREATE TABLE en_credential_definitions (
  id CHAR(36) PRIMARY KEY, code VARCHAR(60) NOT NULL UNIQUE, title JSON NOT NULL, criteria JSON NOT NULL,
  validity_months INT NULL, issuer_key_id VARCHAR(80) NOT NULL
);

CREATE TABLE en_credentials (
  id CHAR(36) PRIMARY KEY, definition_id CHAR(36) NOT NULL, educator_id CHAR(36) NOT NULL, issued_at DATETIME(3) NOT NULL,
  expires_at DATETIME(3) NULL, verification_code VARCHAR(20) NOT NULL UNIQUE,
  signed_payload JSON NOT NULL,                         -- Open Badges 3.0 / W3C VC document
  revoked_at DATETIME(3) NULL, revocation_reason VARCHAR(255) NULL,
  CONSTRAINT fk_cr_def FOREIGN KEY (definition_id) REFERENCES en_credential_definitions(id)
);

CREATE TABLE en_resources (
  id CHAR(36) PRIMARY KEY, owner_type VARCHAR(8) NOT NULL CHECK (owner_type IN ('iqskool','educator','school')),
  owner_id CHAR(36) NULL, org_id CHAR(36) NULL,
  kind VARCHAR(16) NOT NULL CHECK (kind IN ('lesson_plan','scheme_of_work','lesson_note','worksheet','slides','rubric','question_set','video','lab')),
  title VARCHAR(200) NOT NULL, framework_code VARCHAR(20) NULL, class_level VARCHAR(12) NULL, subject VARCHAR(20) NULL,
  term TINYINT NULL, week TINYINT NULL, licence VARCHAR(20) NOT NULL, price_minor BIGINT NULL, currency CHAR(3) NULL,
  current_version INT NOT NULL DEFAULT 1, status VARCHAR(10) NOT NULL CHECK (status IN ('draft','in_review','published','removed')),
  rating_avg FLOAT NULL, rating_count INT NOT NULL DEFAULT 0,
  KEY ix_res_browse (status, framework_code, class_level, subject, term),
  FULLTEXT KEY ft_res_title (title)
);

CREATE TABLE en_communities (id CHAR(36) PRIMARY KEY, name VARCHAR(120) NOT NULL, topic VARCHAR(60) NOT NULL, region VARCHAR(40) NULL,
  visibility VARCHAR(8) NOT NULL DEFAULT 'members' CHECK (visibility IN ('members','invite')));
CREATE TABLE en_posts (id CHAR(36) PRIMARY KEY, community_id CHAR(36) NOT NULL, author_id CHAR(36) NOT NULL, parent_id CHAR(36) NULL, body TEXT NOT NULL,
  moderation VARCHAR(10) NOT NULL DEFAULT 'pending' CHECK (moderation IN ('pending','approved','removed')),
  KEY ix_post_comm (community_id, created_at), CONSTRAINT fk_post_comm FOREIGN KEY (community_id) REFERENCES en_communities(id));
CREATE TABLE en_mentorships (id CHAR(36) PRIMARY KEY, mentor_id CHAR(36) NOT NULL, mentee_id CHAR(36) NOT NULL, goals TEXT NULL,
  status VARCHAR(10) NOT NULL CHECK (status IN ('proposed','active','completed','ended')), started_on DATE NULL, ended_on DATE NULL);
CREATE TABLE en_job_posts (id CHAR(36) PRIMARY KEY, org_id CHAR(36) NOT NULL, title VARCHAR(160) NOT NULL, description TEXT NOT NULL,
  location VARCHAR(120) NULL, required_credentials JSON NOT NULL DEFAULT '[]', status VARCHAR(10) NOT NULL DEFAULT 'open', closes_on DATE NULL);

CREATE TABLE en_tutors (                               -- Ed-Connect marketplace (phase 4)
  educator_id CHAR(36) PRIMARY KEY, subjects JSON NOT NULL, levels JSON NOT NULL, rate_minor BIGINT NOT NULL, currency CHAR(3) NOT NULL,
  safeguarding_credential_id CHAR(36) NOT NULL,             -- must hold a valid safeguarding certificate
  background_check_status VARCHAR(8) NOT NULL CHECK (background_check_status IN ('pending','cleared','failed','expired')),
  listed BOOLEAN NOT NULL DEFAULT FALSE
);
CREATE TABLE en_bookings (
  id CHAR(36) PRIMARY KEY, tutor_id CHAR(36) NOT NULL, guardian_user_id CHAR(36) NOT NULL, learner_id CHAR(36) NOT NULL, org_id CHAR(36) NOT NULL,
  starts_at DATETIME(3) NOT NULL, duration_min SMALLINT NOT NULL,
  status VARCHAR(10) NOT NULL CHECK (status IN ('requested','confirmed','completed','cancelled','disputed')),
  recording_consent BOOLEAN NOT NULL, guardian_present BOOLEAN NOT NULL DEFAULT FALSE, payment_id CHAR(36) NULL, payout_id CHAR(36) NULL,
  CONSTRAINT fk_bk_tutor FOREIGN KEY (tutor_id) REFERENCES en_tutors(educator_id)
);
CREATE TABLE en_class_rates (                          -- migration 243: Get a Tutor hourly rates (confirmed; seeds/reference/class_rates.sql)
  subject_code VARCHAR(20) NOT NULL,                     -- english | yoruba | mathematics | sciences | commercial
  category VARCHAR(12) NOT NULL,                         -- elementary | junior | senior | alevel (the StudyMate levels)
  mode VARCHAR(8) NOT NULL,                              -- online | home
  hourly_rate_minor INT UNSIGNED NOT NULL, currency CHAR(3) NOT NULL DEFAULT 'NGN', active BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (subject_code, category, mode)
);
CREATE TABLE en_class_bookings (                       -- migration 244: /get-a-tutor bookings, billed per hour; no payment taken yet
  id CHAR(36) PRIMARY KEY, reference VARCHAR(12) NOT NULL UNIQUE,   -- TB-XXXXXX shown to the family
  user_id CHAR(36) NULL, subject_code VARCHAR(20) NOT NULL, category VARCHAR(12) NOT NULL, mode VARCHAR(8) NOT NULL,
  hours_per_week TINYINT UNSIGNED NOT NULL, weeks TINYINT UNSIGNED NOT NULL,   -- 1–10 and 1–24
  hourly_rate_minor INT UNSIGNED NOT NULL, total_minor INT UNSIGNED NOT NULL,  -- copied from en_class_rates; total worked out on the server
  student_name VARCHAR(120) NOT NULL, contact_name VARCHAR(120) NOT NULL, contact_email VARCHAR(254) NOT NULL, contact_phone VARCHAR(30) NOT NULL,
  area VARCHAR(160) NOT NULL DEFAULT '', preferred_times VARCHAR(160) NOT NULL DEFAULT '', notes VARCHAR(1000) NOT NULL DEFAULT '',
  status VARCHAR(12) NOT NULL DEFAULT 'requested' CHECK (status IN ('requested','confirmed','cancelled','completed')),
  CONSTRAINT fk_ecb_rate FOREIGN KEY (subject_code, category, mode) REFERENCES en_class_rates(subject_code, category, mode)
);

CREATE TABLE en_lesson_plans (
  id CHAR(36) PRIMARY KEY, educator_id CHAR(36) NOT NULL, org_id CHAR(36) NULL, framework_code VARCHAR(20) NULL, class_level VARCHAR(12) NULL,
  subject VARCHAR(20) NULL, topic VARCHAR(200) NULL, body JSON NOT NULL, ai_assisted BOOLEAN NOT NULL DEFAULT FALSE, source_resource_id CHAR(36) NULL
);
CREATE TABLE en_report_comments (
  id CHAR(36) PRIMARY KEY, educator_id CHAR(36) NOT NULL, org_id CHAR(36) NOT NULL, class_id CHAR(36) NOT NULL, learner_id CHAR(36) NOT NULL,
  term VARCHAR(12) NOT NULL, draft TEXT NULL, final_text TEXT NULL, ai_assisted BOOLEAN NOT NULL DEFAULT FALSE, approved_at DATETIME(3) NULL,
  UNIQUE KEY uq_rc (class_id, learner_id, term)
);
CREATE TABLE en_time_saved_log (id CHAR(36) PRIMARY KEY, educator_id CHAR(36) NOT NULL, tool VARCHAR(30) NOT NULL, minutes_saved INT NOT NULL, occurred_on DATE NOT NULL);
```

### 5.12 Gamification and classroom (`gm_`, `cls_`)

```sql
CREATE TABLE gm_xp_ledger (                            -- append-only; balances are SUMs cached in Redis
  id CHAR(36) PRIMARY KEY, org_id CHAR(36) NOT NULL, learner_id CHAR(36) NOT NULL, amount INT NOT NULL, reason VARCHAR(40) NOT NULL,
  source_event_id CHAR(36) NOT NULL UNIQUE,                 -- idempotency: one award per event
  KEY ix_xp_learner (learner_id, created_at)
);
CREATE TABLE gm_streaks (learner_id CHAR(36) PRIMARY KEY, current_days INT NOT NULL DEFAULT 0, longest_days INT NOT NULL DEFAULT 0,
  last_active_on DATE NULL, freezes_left TINYINT NOT NULL DEFAULT 2);

CREATE TABLE cls_classes (id CHAR(36) PRIMARY KEY, org_id CHAR(36) NOT NULL, name VARCHAR(80) NOT NULL, class_level VARCHAR(12) NULL,
  academic_year VARCHAR(9) NULL, KEY ix_cls_org (org_id));
CREATE TABLE cls_class_members (class_id CHAR(36) NOT NULL, member_type VARCHAR(8) NOT NULL CHECK (member_type IN ('teacher','learner')),
  member_id CHAR(36) NOT NULL, guardian_approved BOOLEAN NOT NULL DEFAULT FALSE, PRIMARY KEY (class_id, member_type, member_id),
  KEY ix_cm_member (member_id), CONSTRAINT fk_cm_class FOREIGN KEY (class_id) REFERENCES cls_classes(id) ON DELETE CASCADE);
CREATE TABLE cls_assignments (id CHAR(36) PRIMARY KEY, org_id CHAR(36) NOT NULL, class_id CHAR(36) NOT NULL,
  module VARCHAR(10) NOT NULL CHECK (module IN ('studymate','techkids','examprep','olympiad','mindgames','ednet')),
  ref_id CHAR(36) NOT NULL, opens_at DATETIME(3) NOT NULL, due_at DATETIME(3) NULL, created_by CHAR(36) NOT NULL,
  CONSTRAINT fk_as_class FOREIGN KEY (class_id) REFERENCES cls_classes(id));
```

### 5.13 Self-hosted AI usage (`ai_`)

```sql
CREATE TABLE ai_conversations (
  id CHAR(36) PRIMARY KEY, org_id CHAR(36) NOT NULL,
  subject_pseudo_id CHAR(36) NOT NULL,                      -- pseudonymous; never the learner_id
  feature VARCHAR(24) NOT NULL,                         -- tutor, hint, code_feedback, essay_feedback, ednet_lesson_plan
  context_ref JSON NULL, model_deployment VARCHAR(60) NOT NULL
);
CREATE TABLE ai_usage (
  id CHAR(36) NOT NULL, created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3), org_id CHAR(36) NOT NULL,
  feature VARCHAR(24) NOT NULL, model_deployment VARCHAR(60) NOT NULL,
  prompt_tokens INT NOT NULL, completion_tokens INT NOT NULL, gpu_ms INT NULL, cached BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (id, created_at), KEY ix_aiu_org (org_id, created_at)
) PARTITION BY RANGE COLUMNS (created_at) (PARTITION p2027_01 VALUES LESS THAN ('2027-02-01'), PARTITION pmax VALUES LESS THAN (MAXVALUE));
CREATE TABLE ai_safety_events (id CHAR(36) PRIMARY KEY, conversation_id CHAR(36) NOT NULL, stage VARCHAR(6) NOT NULL CHECK (stage IN ('input','output')),
  category VARCHAR(30) NOT NULL, action VARCHAR(10) NOT NULL CHECK (action IN ('allowed','rewritten','blocked','escalated')));
```

### 5.14 Platform and audit (`sys_`, `aud_`)

```sql
CREATE TABLE sys_outbox (
  id CHAR(36) PRIMARY KEY, aggregate_type VARCHAR(40) NOT NULL, aggregate_id CHAR(36) NOT NULL,
  event_type VARCHAR(60) NOT NULL, event_version TINYINT NOT NULL DEFAULT 1, payload JSON NOT NULL, org_id CHAR(36) NULL,
  occurred_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3), published_at DATETIME(3) NULL,
  is_pending TINYINT AS (IF(published_at IS NULL, 1, NULL)) VIRTUAL,
  KEY ix_outbox_pending (is_pending, occurred_at)
);
CREATE TABLE sys_inbox_dedup (consumer VARCHAR(60) NOT NULL, event_id CHAR(36) NOT NULL,
  processed_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3), PRIMARY KEY (consumer, event_id));
CREATE TABLE sys_idempotency_keys (principal_id CHAR(36) NOT NULL, idem_key VARCHAR(80) NOT NULL, request_hash BINARY(32) NOT NULL,
  response_status SMALLINT NULL, response_body JSON NULL, expires_at DATETIME(3) NOT NULL, PRIMARY KEY (principal_id, idem_key));
CREATE TABLE sys_feature_switches (code VARCHAR(60) PRIMARY KEY, enabled BOOLEAN NOT NULL DEFAULT FALSE,
  depends_on JSON NOT NULL DEFAULT '[]', early_access_org_ids JSON NOT NULL DEFAULT '[]');
CREATE TABLE sys_migrations (version VARCHAR(10) PRIMARY KEY, name VARCHAR(120) NOT NULL, checksum CHAR(64) NOT NULL,
  applied_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3));

CREATE TABLE aud_audit_log (
  id CHAR(36) NOT NULL, at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  actor_type VARCHAR(8) NOT NULL, actor_id CHAR(36) NULL, org_id CHAR(36) NULL,
  action VARCHAR(60) NOT NULL,                          -- consent.revoke, learner.export, admin.refund
  target_type VARCHAR(30) NULL, target_id CHAR(36) NULL, ip_hash BINARY(32) NULL, details JSON NULL,
  PRIMARY KEY (id, at), KEY ix_aud_target (target_type, target_id)
) PARTITION BY RANGE COLUMNS (at) (PARTITION p2027 VALUES LESS THAN ('2028-01-01'), PARTITION pmax VALUES LESS THAN (MAXVALUE));
-- The app's DB user has INSERT and SELECT only on aud_audit_log (no UPDATE/DELETE).
```

---

### 5.15 Resource Hub (`rs_`)

IQSkool's own and affiliate eBooks, software, ed-tools and kits. Rules: [resource-hub.md](./resource-hub.md). These are the applied migrations 163–170.

```sql
CREATE TABLE IF NOT EXISTS rs_categories (
  code VARCHAR(30) PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  kind VARCHAR(12) NOT NULL CHECK (kind IN ('ebook','eworkbook','software','edtool','kit','other')),
  summary VARCHAR(255) NOT NULL DEFAULT '',
  sort_order SMALLINT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rs_items (
  id CHAR(36) PRIMARY KEY,
  slug VARCHAR(100) NOT NULL,
  category_code VARCHAR(30) NOT NULL,
  ownership VARCHAR(10) NOT NULL CHECK (ownership IN ('own','affiliate')),
  title VARCHAR(200) NOT NULL,
  summary VARCHAR(600) NOT NULL DEFAULT '',
  creator VARCHAR(160) NULL,
  levels JSON NOT NULL DEFAULT '[]',
  subjects JSON NOT NULL DEFAULT '[]',
  min_age TINYINT NOT NULL DEFAULT 5,
  max_age TINYINT NOT NULL DEFAULT 18,
  audience VARCHAR(10) NOT NULL DEFAULT 'learner' CHECK (audience IN ('learner','parent','teacher','school')),
  format VARCHAR(12) NOT NULL CHECK (format IN ('epub','pdf','web_app','download','licence_key','physical')),
  cover_ref VARCHAR(255) NULL,
  file_ref VARCHAR(255) NULL,
  included_in_tier VARCHAR(8) NULL CHECK (included_in_tier IN ('free','pro','elite','genius')),
  price_minor BIGINT NULL,
  currency CHAR(3) NULL,
  affiliate_partner_id CHAR(36) NULL,
  affiliate_url VARCHAR(500) NULL,
  licence VARCHAR(60) NOT NULL DEFAULT 'iqskool',
  safety_reviewed_by CHAR(36) NULL,
  safety_reviewed_at DATETIME(3) NULL,
  privacy_reviewed_at DATETIME(3) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','in_review','published','coming_soon','retired')),
  sort_order SMALLINT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_item_slug (slug),
  KEY ix_item_browse (status, category_code, ownership),
  FULLTEXT KEY ft_item (title, summary),
  CONSTRAINT fk_item_cat FOREIGN KEY (category_code) REFERENCES rs_categories(code),
  CONSTRAINT ck_item_affiliate CHECK (ownership = 'own' OR affiliate_url IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rs_affiliate_partners (
  id CHAR(36) PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  programme VARCHAR(160) NOT NULL DEFAULT '',
  website VARCHAR(255) NULL,
  commission_bps INT NOT NULL DEFAULT 0,
  cookie_days SMALLINT NOT NULL DEFAULT 30,
  payout_terms VARCHAR(255) NOT NULL DEFAULT '',
  contract_ref VARCHAR(120) NULL,
  privacy_reviewed_at DATETIME(3) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','active','paused','ended')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rs_affiliate_clicks (
  id CHAR(36) PRIMARY KEY,
  item_id CHAR(36) NOT NULL,
  partner_id CHAR(36) NOT NULL,
  user_id CHAR(36) NOT NULL,
  click_token CHAR(32) NOT NULL,
  ip_hash BINARY(32) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_click_token (click_token),
  KEY ix_click_partner (partner_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rs_affiliate_conversions (
  id CHAR(36) PRIMARY KEY,
  partner_id CHAR(36) NOT NULL,
  click_token CHAR(32) NULL,
  partner_ref VARCHAR(120) NOT NULL,
  sale_minor BIGINT NOT NULL,
  commission_minor BIGINT NOT NULL,
  currency CHAR(3) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','approved','paid','reversed')),
  reported_at DATETIME(3) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_conversion (partner_id, partner_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rs_library_items (
  id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NULL,
  user_id CHAR(36) NULL,
  item_id CHAR(36) NOT NULL,
  source VARCHAR(16) NOT NULL CHECK (source IN ('plan','purchase','school','free','guardian_approved')),
  granted_by CHAR(36) NULL,
  granted_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  expires_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_lib_learner (learner_id),
  KEY ix_lib_user (user_id),
  KEY ix_lib_org (org_id),
  CONSTRAINT fk_lib_item FOREIGN KEY (item_id) REFERENCES rs_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rs_licence_keys (
  id CHAR(36) PRIMARY KEY,
  item_id CHAR(36) NOT NULL,
  key_enc VARBINARY(512) NOT NULL,
  library_item_id CHAR(36) NULL,
  assigned_at DATETIME(3) NULL,
  expires_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_key_item (item_id, library_item_id),
  CONSTRAINT fk_key_item FOREIGN KEY (item_id) REFERENCES rs_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rs_reading_progress (
  learner_id CHAR(36) NOT NULL,
  item_id CHAR(36) NOT NULL,
  org_id CHAR(36) NOT NULL,
  position VARCHAR(120) NOT NULL DEFAULT '',
  percent TINYINT NOT NULL DEFAULT 0,
  minutes_read INT NOT NULL DEFAULT 0,
  last_read_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (learner_id, item_id),
  CONSTRAINT fk_rp_item FOREIGN KEY (item_id) REFERENCES rs_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 5.16 Q-fit Academy (`qf_`)

The in-person chess and taekwondo club (/q-fit-academy). Locations, media links and sample photos are settings in
`config/qfit.php`; only events and registrations are stored. Migrations 241–242.

```sql
CREATE TABLE qf_events (                               -- migration 241: Event Hub (upcoming = not yet ended; archive = ended)
  id CHAR(36) PRIMARY KEY, title VARCHAR(160) NOT NULL, summary VARCHAR(500) NOT NULL DEFAULT '',
  programme VARCHAR(12) NOT NULL DEFAULT 'both' CHECK (programme IN ('chess','taekwondo','both')),
  location VARCHAR(12) NOT NULL CHECK (location IN ('akobo','ui','online')),
  starts_at DATETIME NOT NULL, ends_at DATETIME NULL, photo_url VARCHAR(255) NOT NULL DEFAULT '',
  facebook_url VARCHAR(255) NOT NULL DEFAULT '', youtube_id VARCHAR(20) NOT NULL DEFAULT '',   -- the event's album and video, once posted
  status VARCHAR(10) NOT NULL DEFAULT 'published' CHECK (status IN ('draft','published','cancelled')),
  KEY ix_qfe_when (status, starts_at)
);
CREATE TABLE qf_registrations (                        -- migration 242: /q-fit-academy/register (not an account sign-up)
  id CHAR(36) PRIMARY KEY, reference VARCHAR(12) NOT NULL UNIQUE,   -- QF-XXXXXX
  location VARCHAR(12) NOT NULL CHECK (location IN ('akobo','ui')),
  programme VARCHAR(12) NOT NULL CHECK (programme IN ('chess','taekwondo','both')),
  child_name VARCHAR(120) NOT NULL, child_dob DATE NOT NULL,         -- ages 5–17 on the day of registration
  experience VARCHAR(12) NOT NULL DEFAULT 'none' CHECK (experience IN ('none','some','competes')),
  guardian_name VARCHAR(120) NOT NULL, guardian_email VARCHAR(254) NOT NULL, guardian_phone VARCHAR(30) NOT NULL,
  preferred_days VARCHAR(40) NOT NULL DEFAULT '', notes VARCHAR(1000) NOT NULL DEFAULT '', consent_at DATETIME(3) NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'new' CHECK (status IN ('new','contacted','enrolled','cancelled')),
  KEY ix_qfr_status (location, status, created_at)
);
```

Retention: registrations are deleted 24 months after their last status change (§13).

---

## 6. Multi-tenant isolation

MariaDB has no row-level security, so isolation is enforced in three layers:

1. **One query path.** Tenant tables are read and written only through helpers in `includes/db_functions.php`:

```php
// Every tenant query goes through these helpers; org IDs come from the verified session, never from input.
function tenant_select(string $sql, array $params = []): array {
    [$inList, $orgParams] = in_placeholders(current_org_ids());
    $sql = str_replace('{tenant}', "org_id IN ($inList)", $sql);   // e.g. "SELECT ... FROM sm_roadmaps WHERE {tenant} AND learner_id = ?"
    return db_all($sql, array_merge($orgParams, $params));
}
```

2. **A CI check** scans `includes/` and fails the build if a query on a table with an `org_id` column doesn't contain `{tenant}` (or is not on an explicit allow-list such as staff reports).
3. **Leakage tests**: feature tests sign in as users of two organisations and assert that every page, handler and API endpoint returns only the caller's data.

- A learner linked to a household **and** a school has rows under the household `org_id`. The school sees them only through `cls_class_members` + consent `school_share:<org>`, enforced in `authz_functions.php`.
- **Database users:** `iqs_app` (DML on application tables, INSERT/SELECT on `aud_`), `iqs_migrator` (DDL, CI/CD only), `iqs_report_ro` (replicas, views without personal columns), `iqs_support` (audited break-glass).

---

## 7. Indexing and partitioning

| Table | Strategy | Reason |
|---|---|---|
| `sm_attempts`, `an_learning_events`, `ai_usage`, `ntf_deliveries` | **Monthly `RANGE COLUMNS` partitions**; a monthly cron adds the next partition and archives old ones to S3 (Parquet/CSV) | Highest write volume; cheap retention |
| `aud_audit_log` | Yearly partitions | Long retention, append-only |
| `mg_games` | Monthly partitions after 10M rows | Game history grows fast |
| `cnt_item_skills`, `cnt_item_exam_tags` | Two-way composite indexes | Adaptive item selection by skill and exam |
| `sm_mastery_states` | PK `(learner_id, skill_id)` + `(learner_id, next_review_at)` | Due-review queue per learner |
| `mg_ratings` | `(pool, rating)` | Leaderboard snapshots and matchmaking bands |
| `sys_outbox` | Virtual `is_pending` column + index | Relay polling stays proportional to pending rows |
| Lessons, resources, help articles | `FULLTEXT` indexes | Site and library search |

Partitioned InnoDB tables can't have foreign keys, so those tables use application-level integrity and nightly orphan checks. Every foreign-key column has an index; `EXPLAIN` plans for the hot queries are checked in CI on a seeded database; the slow-query log is reviewed weekly.

---

## 8. Redis keyspace design

| Key pattern | Type | TTL | Purpose |
|---|---|---|---|
| `sess:{sessionId}` | hash | 30 d sliding | Web session metadata |
| `ent:{orgId}:{learnerId}` | hash | 10 min | Entitlement cache (invalidated by `subscription.*` events) |
| `rl:{principal}:{bucket}` | string (counter) | window | Rate limiting (sliding window) |
| `lb:{scope}:{period}` e.g. `lb:class:{classId}:2026-W47` | sorted set | period + 30 d | Leaderboards (XP, contest scores) |
| `lb:contest:{contestId}:live` / `:frozen` | sorted set | contest + 7 d | Live and frozen contest boards |
| `mm:{pool}:{band}:{region}` | sorted set (by rating) | — | Matchmaking queues |
| `room:{roomId}` | hash / RedisJSON | game + 1 h | Realtime room state (authoritative copy; snapshot to S3 at end) |
| `ai:quota:{orgId}:{learnerPseudo}:{date}` | counter | 48 h | Per-learner AI message quotas |
| `ai:cache:{hash(prompt,ctx,model)}` | string | 7 d | Response cache for common hints |
| `q:{queue}` | list | — | PHP job queues (workers pop with `BLPOP`) |
| `streak:{learnerId}` | hash | 48 h | Hot streak state (ledger in PG) |

Redis runs in cluster mode with AOF persistence. Losing Redis can never lose a learner's progress, because MariaDB always holds the durable copy.

---

## 9. Analytics tables

Analytics starts inside MariaDB and is served from a **replica**, so reporting never slows the primary.

```sql
CREATE TABLE an_learning_events (                      -- xAPI-style statements
  id CHAR(36) NOT NULL, event_time DATETIME(3) NOT NULL, org_id CHAR(36) NOT NULL,
  subject_pseudo_id CHAR(36) NOT NULL,                      -- pseudonymous; no names or emails
  band VARCHAR(8) NOT NULL, country CHAR(2) NOT NULL,
  module VARCHAR(10) NOT NULL,                          -- studymate, techkids, examprep, olympiad, mindgames, ednet
  verb VARCHAR(20) NOT NULL,                            -- attempted, completed, mastered, played, won
  object_type VARCHAR(20) NOT NULL, object_id VARCHAR(60) NOT NULL,
  success BOOLEAN NULL, score FLOAT NULL, duration_ms INT NULL,
  device_class VARCHAR(10) NULL, network_type VARCHAR(10) NULL, props JSON NULL,
  PRIMARY KEY (id, event_time), KEY ix_ev_org_time (org_id, event_time), KEY ix_ev_module (module, verb, event_time)
) PARTITION BY RANGE COLUMNS (event_time) (PARTITION p2027_01 VALUES LESS THAN ('2027-02-01'), PARTITION pmax VALUES LESS THAN (MAXVALUE));
```

Nightly PHP jobs build summary tables (`an_daily_learner_activity`, `an_item_stats` for IRT calibration, cohort retention, school dashboards, AI cost per tenant). **Scaling rule:** when replica reports exceed agreed run times, events are also streamed to a columnar store (for example ClickHouse) from the same table; MariaDB stays the source.

---

## 10. Vector store for self-hosted AI

A **separate MariaDB 11.8 instance** (`iqskool_ai`) on the AI subnet, using MariaDB's native `VECTOR` type and vector index, so AI load never competes with the main database.

```sql
CREATE TABLE rag_chunks (
  id               CHAR(36) PRIMARY KEY,
  source_type      VARCHAR(16) NOT NULL,                -- lesson, item_solution, glossary, ednet_resource, help
  source_id        CHAR(36) NOT NULL,
  source_version   INT NOT NULL,
  framework_code   VARCHAR(20) NULL,
  band             VARCHAR(8) NOT NULL,
  subject          VARCHAR(20) NULL,
  language         VARCHAR(10) NOT NULL,
  content          TEXT NOT NULL,
  embedding        VECTOR(1024) NOT NULL,               -- dimension matches the self-hosted embedding model
  embedding_model  VARCHAR(60) NOT NULL,                -- re-embed when the model changes
  KEY ix_chunk_filter (band, subject, language),
  VECTOR INDEX (embedding) DISTANCE=cosine
);

-- Retrieval (from the PHP AI gateway):
-- SELECT id, content FROM rag_chunks
--  WHERE band = ? AND subject = ? AND language = ?
--  ORDER BY VEC_DISTANCE_COSINE(embedding, VEC_FromText(?)) LIMIT 8;
```

- Only **approved, published content** is embedded. Learner conversations are **never** embedded into the shared index.
- Re-embedding is a batch job keyed by `embedding_model`, so models can be swapped safely.
- The same database holds `rag_prompt_templates` (versioned prompts, see PROMPT_LOG.md Part B) and `rag_eval_runs` (eval results per model deployment).

---

## 11. Object storage layout

```
s3://iqs-media-{env}/            public via CDN (signed URLs for premium)
  lessons/{lessonId}/{version}/hls/{rendition}/...
  items/{itemId}/{version}/...
s3://iqs-private-{env}/          private, KMS-encrypted
  submissions/{orgId}/{learnerId}/{submissionId}/...
  labruns/{orgId}/{learnerId}/{runId}.tar.zst
  games/{yyyy}/{mm}/{gameId}.pgn|.json
  certificates/{orgId}/{certificateId}.pdf
  exports/{orgId}/{requestId}.zip      (expires in 7 days)
s3://iqs-packs-{env}/            signed offline content packs
  {framework}/{classLevel}/{subject}/{packVersion}.pack
s3://iqs-models-{env}/           self-hosted AI model weights (private, no public access)
  {modelName}/{revision}/...
s3://iqs-backups-{env}/          WAL archives, snapshots, partition archives (Parquet)
```

Every object key that belongs to a learner starts with `{orgId}/{learnerId}`, so erasure is a prefix delete.

---

## 12. Migrations, HA, backup and scaling path

**Migrations**
- Plain SQL files in `database/migrations/` named `001_create_acc_users.sql`, `002_…`, applied in order by `scripts/db-migrate.php`, which records each file's checksum in `sys_migrations` and regenerates `schema.sql`, `install.sql` and `upgrade.sql`.
- The AI database (`rag_chunks` with VECTOR embeddings, `rag_prompt_templates`, `rag_eval_runs`) has its own files in `database/migrations_ai/`, applied with `php scripts/db-migrate.php --ai` to `DB_AI_NAME` (default `iqskool_ai`, created if missing) with its own `sys_migrations`. It needs MariaDB 11.7 or later.
- Status on 2 Dec 2026: 202 main migrations and 3 AI migrations written and applied; no placeholders remain. A fresh database migrates and seeds (reference and demo) with nothing skipped.
- **Never edit an applied migration** (CI fails if a checksum changes). Fixes are new migrations. The one exception is the December 2026 MySQL-compatibility rewrite (UUID → `CHAR(36)`, JSON defaults, named checks): `database/legacy-checksums.tsv` keeps the old checksums, and `db-migrate.php` accepts them, converts any native `UUID` columns to `CHAR(36)` (dropping and restoring the foreign keys around them), names the widened checks, and records the new checksums. Data is untouched.
- **Expand → migrate → contract** for breaking changes: add the column, backfill in throttled batches from a PHP CLI job, switch reads, drop the old column one release later. Large `ALTER TABLE`s use `ALGORITHM=INSTANT` or `INPLACE, LOCK=NONE` where MariaDB supports it.
- Seeds: `database/seeds/reference/*.sql` (subjects, exams, bands, price book) are separate from `database/seeds/demo/*.sql` (demo users per role), and demo seeds never run in production.

**High availability and backup**
- Primary + at least one replica with GTID replication; **MaxScale** for read/write splitting and automatic failover (or the managed service's equivalent).
- Binary logs archived continuously (point-in-time recovery 14–35 days); nightly `mariabackup` full backups encrypted and copied off-site to the DR region (af-south-1).
- RPO ≤ 15 min, RTO ≤ 4 h; monthly restore test into an isolated server, recorded in the ops log.

**Scaling path**

| Stage | Trigger | Action |
|---|---|---|
| 1 | Launch | One primary + 1 replica, partitioned hot tables, Redis cache |
| 2 | Replica lag or read load > 60% | Add replicas; route dashboards, reports and exports to replicas |
| 3 | Reporting too slow on replicas | Stream `an_learning_events` to a columnar store |
| 4 | Write hotspot in one module | Move that module's tables (one prefix) to their own MariaDB cluster; possible because there are no cross-module foreign keys |
| 5 | Very large tenants or residency contracts | Dedicated cluster per region (`org_organizations.data_region`), with a routing lookup in `db_functions.php` |

---

## 13. Retention, erasure and residency

| Data | Retention |
|---|---|
| Account, profile, progress | While active; anonymised 24 months after last activity of a child account |
| Attempts / learning events | 36 months (identifiable), then aggregated |
| AI conversations | 30 days (for safety review), then deleted; usage metrics kept without content |
| Voice recordings | Not stored by default; if consented, 30 days max |
| Payments / invoices | 7 years (tax law), minimised to what is legally required |
| Audit log | 7 years |
| Safeguarding cases | Per legal advice; restricted access |
| EdNet appraisal records | Set by the school's HR policy (default: employment + 2 years); visible only to appraisee, appraisers and authorised leaders |
| Q-fit registrations, Get a Tutor bookings | 24 months after the last status change, then deleted (clean-up job still to be written) |
| EdNet credentials and CPD log | Kept while the educator's account exists (they own them); revocation records kept 7 years |

**Erasure flow:** guardian request → `learner.erasure_requested` event → each module's PHP listener deletes or anonymises its rows (keyed by `learner_id`) and confirms → object storage prefix delete → analytics rows are re-keyed to a tombstone pseudo-id → completion recorded in `aud_audit_log`.

**Residency:** `organizations.data_region` decides where a tenant's data lives. Default is the primary region. A Nigeria-hosted cluster (local data centre) can be added for schools or government contracts that require it. Because AI is self-hosted (see ARCHITECTURE.md §11), AI processing can follow the same region rule.

## Addendum — sign-in and roles (migrations 171–178, step 0.7, 18 Nov 2026)

| Migration | Change | Why |
|---|---|---|
| 171 `acc_staff_roles` | `(user_id, role)` with role in admin, game_manager, exam_manager, author, safeguarding, support, finance, ml | Staff can hold several team roles; each maps to a dashboard (`config/dashboards.json`) |
| 172 `acc_email_tokens` | `purpose` (verify_email, reset_password, guardian_consent), `token_hash BINARY(32)` unique, `expires_at`, `used_at` | Single-use email links; only the SHA-256 of the token is stored |
| 173 `acc_users` | `status` adds `pending_verification`, `pending_consent`; new `birth_year`, `birth_month`, `terms_accepted_at` | Account lifecycle and age rules for self-registered students |
| 174 `acc_oauth_identities` | providers add facebook, linkedin, devmock; new `email`, `last_login_at` | Social sign-in |
| 175 `cns_consents` | method adds `guardian_email_link` | Guardian approval by emailed link |
| 176 `prf_learner_profiles` | `user_id` (nullable, unique) | Link a 13+ learner's own account to their profile |
| 177 `acc_users` | `guardian_email` (cleared after consent) | Where to send the approval request |
| 178 data | `auth.registration` switch on | Step 0.7 shipped |

### Built 18 Nov 2026 (steps 0.7b, 1.5, 2.4, 3.4)

Placeholder migrations now hold real DDL: 094 `an_learning_events` (partitioned by half-year), 106–108 `mg_ratings`/`mg_games`/`mg_game_participants`, 132–137 Olympiad seasons/contests/registrations/results, 148–153 appraisal frameworks/cycles/appraisals/observations/evidence/goals, 123–127 CPD courses/enrolments/log and credentials. Differences from §5: `en_cpd_courses.audience`, `en_cpd_enrollments.completed_modules` (JSON), `en_appraisals.self_submitted_at`/`manager_signed_at`, `en_appraisal_evidence.title`/`indicator_code`, `en_observations.strengths`/`next_steps`, `ol_results.participants`/`award`, `mg_ratings.peak_rating`. New: 179 `rpt_share_links`, 180 consent method `guardian_account`, 181 wider `ol_results.award`.

Until the generated data dictionary replaces §5 (see [efficiency-and-qa.md](./efficiency-and-qa.md) D-02), this table is the reference for these changes; the DDL is in the migration files.

## Addendum — announcement bar (migration 246, PL-066, 15 Dec 2026)

The bar at the top of every public page is stored in `ntf_announcements` and managed by admins at `/admin/announcements`
(`includes/announcement_functions.php`, handler `/handlers/admin-announcement`).

| Column | Type | Notes |
|---|---|---|
| `id` | CHAR(36) | UUID v7 |
| `message` | VARCHAR(240) | 5–240 characters |
| `link_url`, `link_text` | VARCHAR(300), VARCHAR(60) | optional; a same-site `/path` or an `https://` URL, both or neither |
| `tone` | VARCHAR(10) | `info`, `promo` or `alert` (bar colour) |
| `priority` | SMALLINT | −100 to 100; the bar shows the highest first |
| `starts_at`, `ends_at` | DATETIME(3), UTC | live while `starts_at <= now < ends_at`; `ends_at` NULL = no end |
| `status` | VARCHAR(10) | `active` or `archived` (hidden early by an admin) |
| `created_by`, `created_at`, `updated_at` | | who and when |

Index `ix_nan_live (status, starts_at, ends_at)`. Rows are never deleted when they expire, so the admin page lists past
announcements as **Expired** (state is worked out from the dates: live, scheduled, expired, archived). Up to five live
announcements rotate in the bar (`ANNOUNCEMENT_MAX_LIVE`). Every change is written to the audit log. If the database is
down the bar falls back to the launch message in `lang/en/marketing.php` (`prelaunch`). The launch message is seeded by
`database/seeds/reference/announcements.sql`.

## Addendum — curriculum settings and ExamPrep levels (migration 257, PL-081, 17 Dec 2026)

**`cur_topic_settings`** — admin overrides for the StudyMate curriculum (`/admin/curriculum`, `includes/curriculum_functions.php`).
PK `(level_code, subject_code, topic_code)`. `term` TINYINT NULL (1–3; NULL = the reviewed term), `hidden` BOOLEAN (topic left
out of the curriculum, diary and lessons), `updated_by`, `updated_at`. A row that goes back to "as reviewed" and not hidden is
deleted. Switching a whole subject on or off uses the existing subject switch. Every change is audited.

**`ep_items`** — the ExamPrep question bank by difficulty. `id` CHAR(36), `level_code`, `subject_code`, `topic_code`,
`difficulty` (`adv`, `genius`, `super-kid`), `question`, `options` JSON, `answer`, `explanation`, `source_ref` UNIQUE (makes the
import idempotent), `active`, timestamps. Standard (`std`) uses the StudyMate practice items and is not stored here. `adv` is
imported from the StudyMate topic quizzes; `genius` and `super-kid` from `content/examprep/bank/*.json` (`ep_bank_import()`,
run by `scripts/db-seed.php`). A level is offered only when it has at least 10 items for the exam.

**`ep_mock_plans`** — the learner's planned next mock date. PK `(learner_id, exam_code)`, `planned_for` DATE, `difficulty`.
Deleted when the mock is started.

**Changed columns:** `ep_cbt_sessions.difficulty` VARCHAR(10) default `std`, `ep_cbt_sessions.kind` VARCHAR(8) default `mock`,
key `ix_cbt_month`; `ep_exams.kind` VARCHAR(8) default `external` (`term` for the four end-of-term mocks, which are hidden from
the exam lists). One self-started mock per learner per calendar month (scheduled mocks are exempt).

