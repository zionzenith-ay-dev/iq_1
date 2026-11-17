# IQBoom SmartKids — Database Architecture

> Companion to [ARCHITECTURE.md](./ARCHITECTURE.md). This document defines the data stores, schemas, conventions, table designs, tenancy isolation, scaling and lifecycle rules for the platform.

---

## Contents

1. [Store topology](#1-store-topology)
2. [Design conventions](#2-design-conventions)
3. [Schema map (module → schema → tables)](#3-schema-map)
4. [Entity-relationship overview](#4-entity-relationship-overview)
5. [Table definitions (DDL)](#5-table-definitions-ddl)
6. [Multi-tenant isolation (RLS)](#6-multi-tenant-isolation-row-level-security)
7. [Indexing and partitioning](#7-indexing-and-partitioning)
8. [Redis keyspace design](#8-redis-keyspace-design)
9. [ClickHouse analytics model](#9-clickhouse-analytics-model)
10. [Vector store for self-hosted AI](#10-vector-store-for-self-hosted-ai)
11. [Object storage layout](#11-object-storage-layout)
12. [Migrations, HA, backup and scaling path](#12-migrations-ha-backup-and-scaling-path)
13. [Retention, erasure and residency](#13-retention-erasure-and-residency)

---

## 1. Store topology

Each store has one job. PostgreSQL is the **only system of record**. Every other store can be rebuilt from Postgres or from the event stream.

```mermaid
flowchart LR
  APP[core-api / workers / realtime] --> PGB[PgBouncer<br/>transaction pooling]
  PGB --> PGP[(PostgreSQL 16 Primary<br/>OLTP, all module schemas)]
  PGP -- streaming replication --> PGR1[(Read replica 1<br/>dashboards, reports)]
  PGP -- streaming replication --> PGR2[(Read replica 2<br/>search indexer, exports)]
  PGP -- WAL archive / PITR --> S3B[(S3 backups<br/>cross-region copy)]

  APP --> RD[(Redis 7 cluster<br/>cache, sessions, leaderboards, queues)]
  APP -- outbox relay --> NATS[(NATS JetStream<br/>domain events)]
  NATS --> CHI[ClickHouse sink] --> CH[(ClickHouse<br/>analytics)]
  NATS --> MSI[Search indexer] --> MS[(Meilisearch)]

  AI[ai-platform] --> PGV[(PostgreSQL + pgvector<br/>separate AI instance)]
  APP --> OBJ[(Object storage S3/R2)]
```

| Store | Role | Holds | Source of truth? |
|---|---|---|---|
| **PostgreSQL 16 (OLTP)** | System of record | Accounts, tenants, consent, billing, curriculum, content read models, progress, competitions, games metadata | ✅ Yes |
| **PostgreSQL + pgvector (AI)** | Retrieval for self-hosted AI | Chunked curriculum embeddings, prompt registry, eval results | Rebuildable from CMS content |
| **Redis 7** | Speed layer | Sessions, entitlement cache, rate limits, leaderboards, game room state, BullMQ jobs | ❌ (leaderboards are snapshotted to PG) |
| **NATS JetStream** | Event backbone | Domain events (7–30 day retention) | ❌ (outbox in PG is the source) |
| **ClickHouse** | Analytics | Learning events (xAPI-style), product events, contest telemetry | Append-only fact store |
| **Meilisearch** | Search | Catalogue, lessons, help centre | ❌ Rebuildable |
| **Object storage** | Blobs | Media, submissions, PGN/game logs, certificates, content packs, model weights, backups | ✅ for blobs (referenced from PG) |

---

## 2. Design conventions

| Topic | Convention |
|---|---|
| **Primary keys** | `uuid` **v7** (time-ordered, so B-tree indexes stay compact), generated in the application. Never expose sequential integers. |
| **Public IDs** | Prefixed string form in the API (`lrn_01J…`, `org_01J…`), mapped to the uuid internally. |
| **Naming** | `snake_case`; plural table names; FK column `<entity>_id`; booleans `is_*` / `has_*`. |
| **Schemas** | One Postgres **schema per module** (`identity`, `billing`, `studymate` …). A module's DB role has rights only on its own schema. **No cross-schema foreign keys.** IDs from other modules are stored as plain `uuid` columns. |
| **Tenancy** | Every tenant-scoped table has `org_id uuid NOT NULL` plus an RLS policy (§6). |
| **Timestamps** | `timestamptz` everywhere, stored in UTC. `created_at`, `updated_at` default `now()`. Learner-local time zone is kept on the profile for streaks and quiet hours. |
| **Money** | `amount_minor bigint` + `currency char(3)` (ISO 4217). ₦4,500.00 is stored as `450000` with `NGN`. Never use float. |
| **Enums** | Postgres `text` + `CHECK` constraint (easier to evolve than native enums). |
| **Flexible data** | `jsonb` only for genuinely schemaless payloads (item bodies, game configs, settings), always validated by a Zod schema in the app. |
| **Concurrency** | `version int` column for optimistic locking on contended aggregates (roadmaps, subscriptions, contest entries). |
| **Soft delete** | Only where restore is a product feature (`deleted_at`). Erasure of personal data is a **hard delete or anonymisation** (§13). |
| **Child PII** | Minimised: store **birth year + month**, not full date of birth. Phone numbers and guardian verification data are encrypted at field level (`pgcrypto` with KMS-managed keys, or encrypted in the app). |
| **Content versions** | Published content is immutable; rows reference `(content_id, version)`. |
| **Events** | Every state change that other modules care about writes an `outbox` row **in the same transaction**. |

---

## 3. Schema map

| Module (schema) | Owned tables | Notes |
|---|---|---|
| `identity` | `users`, `credentials`, `oauth_identities`, `sessions`, `refresh_tokens`, `devices`, `learner_logins`, `otp_challenges`, `mfa_factors` | Auth for adults and learners |
| `tenancy` | `organizations`, `memberships`, `invitations`, `join_codes`, `seat_allocations` | Household, school, club, tutor-org |
| `profiles` | `learner_profiles`, `guardian_links`, `curriculum_profiles`, `accessibility_settings`, `wellbeing_settings` | One learner across all modules |
| `consent` | `policy_versions`, `consents`, `consent_events` | Verifiable parental consent, audit trail |
| `catalog` | `products`, `product_localizations`, `prices`, `regions`, `tax_rates`, `promotions` | The price book |
| `billing` | `customers`, `subscriptions`, `subscription_items`, `invoices`, `invoice_lines`, `payments`, `refunds`, `provider_events`, `entitlements` | Provider-agnostic |
| `curriculum` | `frameworks`, `subjects`, `skills`, `skill_prerequisites`, `skill_framework_map`, `exam_specs` | The unified skill graph |
| `content` | `lessons`, `lesson_versions`, `items`, `item_versions`, `labs`, `media_assets`, `content_packs` | Read model synced from the CMS |
| `studymate` | `roadmaps`, `roadmap_steps`, `mastery_states`, `practice_sessions`, `attempts`, `srs_cards` | `attempts` is partitioned |
| `techkids` | `courses`, `course_modules`, `enrollments`, `exercises`, `lab_runs`, `projects`, `project_tasks`, `submissions`, `reviews`, `portfolio_items`, `certificates` | |
| `examprep` | `exams`, `mock_blueprints`, `cbt_sessions`, `cbt_responses`, `score_predictions` | |
| `olympiad` | `seasons`, `contests`, `contest_problems`, `registrations`, `contest_submissions`, `results`, `teams`, `integrity_flags` | |
| `mindgames` | `game_titles`, `ratings`, `games`, `game_participants`, `puzzles`, `puzzle_attempts`, `tournaments`, `tournament_pairings`, `quest_worlds`, `quest_levels`, `quest_progress`, `word_lists` | Live state is in Redis |
| `gamification` | `xp_ledger`, `coin_ledger`, `streaks`, `badges`, `learner_badges`, `leagues`, `league_members`, `rules` | Ledger-based (append-only) |
| `classroom` | `classes`, `class_members`, `assignments`, `assignment_targets`, `assignment_results` | |
| `ednet` | `tutors`, `tutor_verifications`, `availability`, `bookings`, `sessions`, `payouts` | Phase 4 |
| `notifications` | `templates`, `preferences`, `deliveries` | |
| `safeguarding` | `reports`, `cases`, `case_actions`, `blocks`, `moderation_queue` | Restricted role |
| `ai` | `ai_conversations`, `ai_messages`, `ai_usage`, `ai_feedback`, `ai_safety_events` | Pseudonymous; short retention |
| `audit` | `audit_log` | Append-only, partitioned |
| `platform` | `outbox`, `inbox_dedup`, `feature_flags_cache`, `idempotency_keys` | Infrastructure tables |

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

---

## 5. Table definitions (DDL)

The DDL below covers the core of each schema. Every table also has `created_at timestamptz NOT NULL DEFAULT now()` and `updated_at timestamptz NOT NULL DEFAULT now()` unless shown otherwise; these are omitted for brevity.

### 5.1 `identity`

```sql
CREATE TABLE identity.users (
  id              uuid PRIMARY KEY,
  email           citext UNIQUE,
  phone_e164_enc  bytea,                       -- encrypted
  phone_hash      bytea UNIQUE,                -- HMAC for lookup
  display_name    text NOT NULL,
  locale          text NOT NULL DEFAULT 'en-NG',
  country         char(2) NOT NULL,
  status          text NOT NULL DEFAULT 'active' CHECK (status IN ('active','locked','deleted')),
  is_staff        boolean NOT NULL DEFAULT false
);

CREATE TABLE identity.credentials (
  user_id         uuid PRIMARY KEY REFERENCES identity.users(id) ON DELETE CASCADE,
  password_hash   text,                         -- argon2id
  password_set_at timestamptz
);

CREATE TABLE identity.learner_logins (           -- learners under a guardian/school
  learner_id      uuid PRIMARY KEY,             -- profiles.learner_profiles.id
  org_id          uuid NOT NULL,
  method          text NOT NULL CHECK (method IN ('pin','picture','password','sso')),
  username        citext,                       -- 13+ only
  secret_hash     text NOT NULL,                -- argon2id of PIN / picture sequence
  failed_attempts int NOT NULL DEFAULT 0,
  locked_until    timestamptz,
  UNIQUE (org_id, username)
);

CREATE TABLE identity.devices (
  id              uuid PRIMARY KEY,
  org_id          uuid NOT NULL,
  label           text,
  platform        text CHECK (platform IN ('android','ios','web')),
  trusted_by      uuid REFERENCES identity.users(id),   -- guardian who trusted it
  last_seen_at    timestamptz
);

CREATE TABLE identity.refresh_tokens (
  id              uuid PRIMARY KEY,
  subject_type    text NOT NULL CHECK (subject_type IN ('user','learner')),
  subject_id      uuid NOT NULL,
  device_id       uuid REFERENCES identity.devices(id),
  family_id       uuid NOT NULL,                -- rotation family, revoke on reuse
  token_hash      bytea NOT NULL UNIQUE,
  expires_at      timestamptz NOT NULL,
  revoked_at      timestamptz
);
```

### 5.2 `tenancy` and `profiles`

```sql
CREATE TABLE tenancy.organizations (
  id              uuid PRIMARY KEY,
  type            text NOT NULL CHECK (type IN ('household','school','club','tutor_org')),
  name            text NOT NULL,
  country         char(2) NOT NULL,
  region_code     text NOT NULL,                -- price-book region, e.g. 'NG','GH','UK'
  currency        char(3) NOT NULL,
  data_region     text NOT NULL DEFAULT 'eu-west-2',
  settings        jsonb NOT NULL DEFAULT '{}'
);

CREATE TABLE tenancy.memberships (
  org_id          uuid NOT NULL REFERENCES tenancy.organizations(id) ON DELETE CASCADE,
  user_id         uuid NOT NULL,
  role            text NOT NULL CHECK (role IN ('owner','guardian','teacher','school_admin','tutor')),
  status          text NOT NULL DEFAULT 'active',
  PRIMARY KEY (org_id, user_id, role)
);

CREATE TABLE tenancy.join_codes (
  code            text PRIMARY KEY,             -- e.g. 'QX7-4KD'
  org_id          uuid NOT NULL,
  class_id        uuid,                         -- classroom.classes.id
  expires_at      timestamptz NOT NULL,
  max_uses        int,
  uses            int NOT NULL DEFAULT 0
);

CREATE TABLE profiles.learner_profiles (
  id              uuid PRIMARY KEY,
  org_id          uuid NOT NULL,                -- owning household or school
  display_name    text NOT NULL,                -- first name / nickname only
  birth_year      smallint NOT NULL,
  birth_month     smallint NOT NULL CHECK (birth_month BETWEEN 1 AND 12),
  band            text NOT NULL CHECK (band IN ('little','junior','teen','senior')),
  band_override   text,
  avatar_id       text,
  languages       text[] NOT NULL DEFAULT '{en}',
  timezone        text NOT NULL DEFAULT 'Africa/Lagos',
  status          text NOT NULL DEFAULT 'active' CHECK (status IN ('active','paused','erased'))
);

CREATE TABLE profiles.curriculum_profiles (
  learner_id      uuid PRIMARY KEY REFERENCES profiles.learner_profiles(id) ON DELETE CASCADE,
  framework_code  text NOT NULL,                -- 'NG-NERDC', 'UK-NC', 'KE-CBC'
  class_level     text NOT NULL,                -- 'JSS2', 'Y7', 'Grade6'
  exam_targets    text[] NOT NULL DEFAULT '{}', -- {'JAMB-UTME-2028','WASSCE'}
  subjects        text[] NOT NULL DEFAULT '{}'
);

CREATE TABLE profiles.guardian_links (
  guardian_user_id uuid NOT NULL,
  learner_id       uuid NOT NULL REFERENCES profiles.learner_profiles(id) ON DELETE CASCADE,
  relationship     text NOT NULL CHECK (relationship IN ('parent','legal_guardian','other')),
  is_primary       boolean NOT NULL DEFAULT false,
  PRIMARY KEY (guardian_user_id, learner_id)
);
```

### 5.3 `consent`

```sql
CREATE TABLE consent.policy_versions (
  id              uuid PRIMARY KEY,
  policy          text NOT NULL,                -- 'privacy','terms','ai_tutor','voice','portfolio_public'
  version         text NOT NULL,
  jurisdiction    text NOT NULL,                -- 'NG','UK','US','GLOBAL'
  published_at    timestamptz NOT NULL,
  UNIQUE (policy, version, jurisdiction)
);

CREATE TABLE consent.consents (
  id              uuid PRIMARY KEY,
  org_id          uuid NOT NULL,
  learner_id      uuid NOT NULL,
  guardian_user_id uuid NOT NULL,
  scope           text NOT NULL,                -- 'account','ai_tutor','voice_practice','school_share:<org>'
  policy_version_id uuid NOT NULL REFERENCES consent.policy_versions(id),
  method          text NOT NULL CHECK (method IN ('card_check','otp_verified_phone','school_agent','id_check')),
  granted_at      timestamptz NOT NULL,
  revoked_at      timestamptz,
  evidence_ref    text                          -- pointer to verification record, not raw data
);
CREATE UNIQUE INDEX consents_active_uq ON consent.consents (learner_id, scope) WHERE revoked_at IS NULL;
```

### 5.4 `catalog` and `billing`

```sql
CREATE TABLE catalog.products (
  id              uuid PRIMARY KEY,
  code            text NOT NULL UNIQUE,         -- 'plan.pro', 'course.data-science'
  kind            text NOT NULL CHECK (kind IN ('plan','course_addon','seat_license','event_entry')),
  tier            text CHECK (tier IN ('free','pro','elite','genius')),
  min_band        text,
  features        jsonb NOT NULL                -- entitlement template
);

CREATE TABLE catalog.prices (
  id              uuid PRIMARY KEY,
  product_id      uuid NOT NULL REFERENCES catalog.products(id),
  region_code     text NOT NULL,                -- 'NG','GH','KE','UK','US','EU'
  currency        char(3) NOT NULL,
  amount_minor    bigint NOT NULL CHECK (amount_minor >= 0),
  billing_interval text NOT NULL CHECK (billing_interval IN ('month','term','year','one_time')),
  interval_count  int NOT NULL DEFAULT 1,       -- 3, 6, 12 for tenure plans
  discount_bps    int NOT NULL DEFAULT 0,       -- 1000 = 10% (6-month), 2000 = 20% (12-month)
  active_from     timestamptz NOT NULL,
  active_to       timestamptz,
  UNIQUE (product_id, region_code, currency, billing_interval, interval_count, active_from)
);

CREATE TABLE billing.subscriptions (
  id              uuid PRIMARY KEY,
  org_id          uuid NOT NULL,
  status          text NOT NULL CHECK (status IN ('trialing','active','past_due','grace','canceled','expired')),
  provider        text NOT NULL CHECK (provider IN ('paystack','flutterwave','stripe','invoice','app_store','play_store')),
  provider_ref    text,
  current_period_start timestamptz NOT NULL,
  current_period_end   timestamptz NOT NULL,
  cancel_at_period_end boolean NOT NULL DEFAULT false,
  version         int NOT NULL DEFAULT 1
);

CREATE TABLE billing.subscription_items (
  id              uuid PRIMARY KEY,
  subscription_id uuid NOT NULL REFERENCES billing.subscriptions(id) ON DELETE CASCADE,
  price_id        uuid NOT NULL,
  quantity        int NOT NULL DEFAULT 1,       -- seats / children
  learner_id      uuid                          -- set for per-learner add-ons
);

CREATE TABLE billing.payments (
  id              uuid PRIMARY KEY,
  org_id          uuid NOT NULL,
  invoice_id      uuid,
  provider        text NOT NULL,
  provider_ref    text NOT NULL,
  method          text,                         -- card, bank_transfer, ussd, mobile_money
  amount_minor    bigint NOT NULL,
  currency        char(3) NOT NULL,
  status          text NOT NULL CHECK (status IN ('pending','succeeded','failed','refunded','disputed')),
  UNIQUE (provider, provider_ref)
);

CREATE TABLE billing.provider_events (           -- raw webhooks, stored before processing
  id              uuid PRIMARY KEY,
  provider        text NOT NULL,
  provider_event_id text NOT NULL,
  payload         jsonb NOT NULL,
  received_at     timestamptz NOT NULL DEFAULT now(),
  processed_at    timestamptz,
  UNIQUE (provider, provider_event_id)
);

CREATE TABLE billing.entitlements (
  id              uuid PRIMARY KEY,
  org_id          uuid NOT NULL,
  learner_id      uuid,                         -- NULL = all learners in org
  feature         text NOT NULL,                -- 'studymate.subjects:all', 'techkids.course:data-science', 'ai.tutor'
  limits          jsonb NOT NULL DEFAULT '{}',  -- {"ai_messages_per_day":50}
  source          text NOT NULL,                -- subscription id / promo / founding
  starts_at       timestamptz NOT NULL,
  expires_at      timestamptz
);
CREATE INDEX entitlements_lookup ON billing.entitlements (org_id, feature, expires_at);
-- (now() can't be used in an index predicate; expired rows are filtered in the query and purged nightly)
```

### 5.5 `curriculum` and `content`

```sql
CREATE TABLE curriculum.skills (
  id              uuid PRIMARY KEY,
  code            text NOT NULL UNIQUE,         -- 'MATH.ALG.LINEAR_EQ.ONE_VAR'
  subject         text NOT NULL,
  title           jsonb NOT NULL,               -- {"en":"Solve linear equations","yo":"..."}
  band            text NOT NULL,
  difficulty      real
);

CREATE TABLE curriculum.skill_prerequisites (
  skill_id        uuid NOT NULL REFERENCES curriculum.skills(id),
  prerequisite_id uuid NOT NULL REFERENCES curriculum.skills(id),
  PRIMARY KEY (skill_id, prerequisite_id),
  CHECK (skill_id <> prerequisite_id)
);

CREATE TABLE curriculum.skill_framework_map (
  skill_id        uuid NOT NULL REFERENCES curriculum.skills(id),
  framework_code  text NOT NULL,                -- 'NG-NERDC','UK-NC','KE-CBC','US-CCSS'
  class_level     text NOT NULL,
  term            smallint,
  external_ref    text,                         -- official objective code
  PRIMARY KEY (skill_id, framework_code, class_level)
);

CREATE TABLE content.items (
  id              uuid PRIMARY KEY,
  current_version int NOT NULL,
  type            text NOT NULL CHECK (type IN ('mcq','multi_select','numeric','short_text','ordering','matching','code','essay')),
  skill_ids       uuid[] NOT NULL,
  exam_tags       text[] NOT NULL DEFAULT '{}', -- {'JAMB-MATH','WASSCE-MATH-2019'}
  band            text NOT NULL,
  source          text NOT NULL,                -- 'original','licensed:<publisher>','past:<exam>:<year>'
  licence         text NOT NULL,
  status          text NOT NULL CHECK (status IN ('draft','review','published','retired'))
);

CREATE TABLE content.item_versions (
  item_id         uuid NOT NULL REFERENCES content.items(id),
  version         int NOT NULL,
  body            jsonb NOT NULL,               -- QTI-style stem, options, media refs
  answer_key      jsonb NOT NULL,               -- never sent to clients during assessments
  solution        jsonb,
  irt_a real, irt_b real, irt_c real,           -- calibrated parameters
  PRIMARY KEY (item_id, version)
);
CREATE INDEX items_skills_gin ON content.items USING gin (skill_ids);
CREATE INDEX items_exam_gin   ON content.items USING gin (exam_tags);
```

### 5.6 `studymate`

```sql
CREATE TABLE studymate.mastery_states (
  org_id          uuid NOT NULL,
  learner_id      uuid NOT NULL,
  skill_id        uuid NOT NULL,
  p_mastery       real NOT NULL DEFAULT 0.1,    -- BKT probability
  attempts        int NOT NULL DEFAULT 0,
  correct         int NOT NULL DEFAULT 0,
  last_attempt_at timestamptz,
  next_review_at  timestamptz,                  -- spaced repetition
  PRIMARY KEY (learner_id, skill_id)
);
CREATE INDEX mastery_review_due ON studymate.mastery_states (learner_id, next_review_at);

CREATE TABLE studymate.roadmaps (
  id              uuid PRIMARY KEY,
  org_id          uuid NOT NULL,
  learner_id      uuid NOT NULL,
  goal            jsonb NOT NULL,               -- {"type":"term","subject":"MATH","ends":"2027-03-31"}
  status          text NOT NULL DEFAULT 'active',
  assigned_by     uuid,                         -- teacher user id, if assigned
  version         int NOT NULL DEFAULT 1
);

CREATE TABLE studymate.roadmap_steps (
  roadmap_id      uuid NOT NULL REFERENCES studymate.roadmaps(id) ON DELETE CASCADE,
  position        int NOT NULL,
  kind            text NOT NULL CHECK (kind IN ('lesson','practice','lab','quiz','quest')),
  ref_id          uuid NOT NULL,
  skill_id        uuid,
  status          text NOT NULL DEFAULT 'todo' CHECK (status IN ('todo','in_progress','done','skipped')),
  due_on          date,
  PRIMARY KEY (roadmap_id, position)
);

-- High-volume: partitioned by month (see §7)
CREATE TABLE studymate.attempts (
  id              uuid NOT NULL,
  org_id          uuid NOT NULL,
  learner_id      uuid NOT NULL,
  item_id         uuid NOT NULL,
  item_version    int NOT NULL,
  session_id      uuid,
  context         text NOT NULL CHECK (context IN ('practice','review','diagnostic','quest','assignment')),
  response        jsonb NOT NULL,
  is_correct      boolean,
  score           real,
  hints_used      smallint NOT NULL DEFAULT 0,
  duration_ms     int,
  client_ts       timestamptz,                  -- offline-captured time
  created_at      timestamptz NOT NULL DEFAULT now(),
  PRIMARY KEY (id, created_at)
) PARTITION BY RANGE (created_at);
CREATE INDEX attempts_learner_time ON studymate.attempts (learner_id, created_at DESC);
```

### 5.7 `techkids`

```sql
CREATE TABLE techkids.courses (
  id              uuid PRIMARY KEY,
  product_code    text NOT NULL,                -- links to catalog.products.code
  slug            text NOT NULL UNIQUE,
  title           jsonb NOT NULL,
  tier            text NOT NULL CHECK (tier IN ('free','pro','elite','genius')),
  min_age         smallint NOT NULL,
  duration_weeks  smallint,
  status          text NOT NULL DEFAULT 'published'
);

CREATE TABLE techkids.enrollments (
  org_id          uuid NOT NULL,
  learner_id      uuid NOT NULL,
  course_id       uuid NOT NULL REFERENCES techkids.courses(id),
  status          text NOT NULL CHECK (status IN ('active','completed','paused','dropped')),
  progress_pct    real NOT NULL DEFAULT 0,
  started_at      timestamptz NOT NULL DEFAULT now(),
  completed_at    timestamptz,
  PRIMARY KEY (learner_id, course_id)
);

CREATE TABLE techkids.lab_runs (
  id              uuid PRIMARY KEY,
  org_id          uuid NOT NULL,
  learner_id      uuid NOT NULL,
  exercise_id     uuid NOT NULL,
  runtime         text NOT NULL,                -- 'pyodide','iframe','runner:python3.12','runner:node22'
  code_ref        text NOT NULL,                -- object storage key
  tests_passed    int, tests_total int,
  verdict         text CHECK (verdict IN ('pass','fail','error','timeout','memory')),
  graded          boolean NOT NULL DEFAULT false
);

CREATE TABLE techkids.projects (
  id              uuid PRIMARY KEY,
  org_id          uuid NOT NULL,
  learner_id      uuid NOT NULL,
  course_id       uuid NOT NULL,
  title           text NOT NULL,
  status          text NOT NULL CHECK (status IN ('todo','doing','review','done')),
  repo_ref        text
);

CREATE TABLE techkids.project_tasks (
  id              uuid PRIMARY KEY,
  project_id      uuid NOT NULL REFERENCES techkids.projects(id) ON DELETE CASCADE,
  column_key      text NOT NULL CHECK (column_key IN ('todo','doing','review','done')),
  position        int NOT NULL,
  title           text NOT NULL
);

CREATE TABLE techkids.portfolio_items (
  id              uuid PRIMARY KEY,
  org_id          uuid NOT NULL,
  learner_id      uuid NOT NULL,
  kind            text NOT NULL,                -- 'project','certificate','badge','game_replay'
  ref_id          uuid NOT NULL,
  visibility      text NOT NULL DEFAULT 'private' CHECK (visibility IN ('private','guardians','class','public')),
  approved_by     uuid                          -- guardian approval required for 'public'
);
```

### 5.8 `examprep`

```sql
CREATE TABLE examprep.mock_blueprints (
  id              uuid PRIMARY KEY,
  exam_code       text NOT NULL,                -- 'JAMB-UTME','WASSCE','BECE','NCEE','GCSE'
  title           text NOT NULL,
  sections        jsonb NOT NULL,               -- subjects, item counts, skill weights
  duration_sec    int NOT NULL,
  rules           jsonb NOT NULL                -- calculator, navigation, review flags
);

CREATE TABLE examprep.cbt_sessions (
  id              uuid PRIMARY KEY,
  org_id          uuid NOT NULL,
  learner_id      uuid NOT NULL,
  blueprint_id    uuid NOT NULL REFERENCES examprep.mock_blueprints(id),
  item_order      uuid[] NOT NULL,              -- frozen at start
  state           text NOT NULL CHECK (state IN ('scheduled','in_progress','submitted','graded','voided')),
  started_at      timestamptz,
  deadline_at     timestamptz,                  -- server-authoritative timer
  submitted_at    timestamptz,
  score           jsonb,                        -- per section, scaled
  version         int NOT NULL DEFAULT 1
);

CREATE TABLE examprep.cbt_responses (
  session_id      uuid NOT NULL REFERENCES examprep.cbt_sessions(id) ON DELETE CASCADE,
  item_id         uuid NOT NULL,
  response        jsonb,
  flagged         boolean NOT NULL DEFAULT false,
  answered_at     timestamptz NOT NULL DEFAULT now(),
  PRIMARY KEY (session_id, item_id)
);
```

### 5.9 `olympiad`

```sql
CREATE TABLE olympiad.contests (
  id              uuid PRIMARY KEY,
  season_id       uuid,
  kind            text NOT NULL CHECK (kind IN ('daily','weekly','monthly','qualifier','final')),
  subject         text NOT NULL,                -- 'MATH','SCIENCE','INFORMATICS','LANGUAGE'
  division        text NOT NULL,                -- band / class group
  region_scope    text NOT NULL,                -- 'NG-LA','NG','AFRICA','DIASPORA','GLOBAL'
  starts_at       timestamptz NOT NULL,
  ends_at         timestamptz NOT NULL,
  rules           jsonb NOT NULL,
  status          text NOT NULL DEFAULT 'scheduled'
);

CREATE TABLE olympiad.registrations (
  contest_id      uuid NOT NULL REFERENCES olympiad.contests(id),
  learner_id      uuid NOT NULL,
  org_id          uuid NOT NULL,
  team_id         uuid,
  school_org_id   uuid,
  status          text NOT NULL DEFAULT 'registered',
  PRIMARY KEY (contest_id, learner_id)
);

CREATE TABLE olympiad.results (
  contest_id      uuid NOT NULL,
  learner_id      uuid NOT NULL,
  score           real NOT NULL,
  penalty_sec     int NOT NULL DEFAULT 0,
  rank            int,
  rating_before   real, rating_after real,
  certificate_ref text,
  PRIMARY KEY (contest_id, learner_id)
);

CREATE TABLE olympiad.integrity_flags (
  id              uuid PRIMARY KEY,
  contest_id      uuid NOT NULL,
  learner_id      uuid NOT NULL,
  signal          text NOT NULL,                -- 'tab_switch','paste','timing','similarity'
  severity        smallint NOT NULL,
  details         jsonb,
  reviewed_by     uuid,
  outcome         text CHECK (outcome IN ('cleared','warning','disqualified'))
);
```

### 5.10 `mindgames`

```sql
CREATE TABLE mindgames.ratings (
  learner_id      uuid NOT NULL,
  pool            text NOT NULL,                -- 'chess:rapid','chess:blitz','words','qmaths:duel'
  rating          real NOT NULL DEFAULT 1200,
  rd              real NOT NULL DEFAULT 350,    -- Glicko-2
  volatility      real NOT NULL DEFAULT 0.06,
  games           int NOT NULL DEFAULT 0,
  PRIMARY KEY (learner_id, pool)
);
CREATE INDEX ratings_pool_rank ON mindgames.ratings (pool, rating DESC);

CREATE TABLE mindgames.games (
  id              uuid PRIMARY KEY,
  title           text NOT NULL CHECK (title IN ('chess','words','qcode','qmaths','qlang')),
  mode            text NOT NULL,                -- 'vs_ai','casual','rated','tournament','daily'
  time_control    text,
  tournament_id   uuid,
  result          text,                         -- '1-0','0-1','1/2-1/2', score json for words
  log_ref         text NOT NULL,                -- PGN / move log in object storage
  started_at      timestamptz NOT NULL,
  finished_at     timestamptz
);

CREATE TABLE mindgames.game_participants (
  game_id         uuid NOT NULL REFERENCES mindgames.games(id) ON DELETE CASCADE,
  learner_id      uuid,                         -- NULL for AI opponent
  seat            smallint NOT NULL,
  ai_level        smallint,
  score           real,
  rating_delta    real,
  PRIMARY KEY (game_id, seat)
);

CREATE TABLE mindgames.quest_levels (
  id              uuid PRIMARY KEY,
  world_id        uuid NOT NULL,
  game            text NOT NULL CHECK (game IN ('qcode','qmaths','qlang')),
  position        int NOT NULL,
  config          jsonb NOT NULL,               -- grid/map, goals, allowed blocks, skill refs
  skill_ids       uuid[] NOT NULL DEFAULT '{}'
);

CREATE TABLE mindgames.quest_progress (
  learner_id      uuid NOT NULL,
  level_id        uuid NOT NULL REFERENCES mindgames.quest_levels(id),
  org_id          uuid NOT NULL,
  stars           smallint NOT NULL DEFAULT 0,
  best_solution_ref text,
  completed_at    timestamptz,
  PRIMARY KEY (learner_id, level_id)
);
```

### 5.11 `gamification` (ledger pattern)

```sql
CREATE TABLE gamification.xp_ledger (
  id              uuid PRIMARY KEY,
  org_id          uuid NOT NULL,
  learner_id      uuid NOT NULL,
  amount          int NOT NULL,
  reason          text NOT NULL,                -- rule code
  source_event_id uuid NOT NULL UNIQUE,         -- idempotency: one award per event
  created_at      timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE gamification.streaks (
  learner_id      uuid PRIMARY KEY,
  current_days    int NOT NULL DEFAULT 0,
  longest_days    int NOT NULL DEFAULT 0,
  last_active_on  date,                         -- in learner's local timezone
  freezes_left    smallint NOT NULL DEFAULT 2
);
-- Balances are derived (SUM) and cached in Redis; the ledger is never updated, only appended.
```

### 5.12 `classroom`

```sql
CREATE TABLE classroom.classes (
  id              uuid PRIMARY KEY,
  org_id          uuid NOT NULL,                -- school / club / tutor org
  name            text NOT NULL,                -- 'JSS2 Gold'
  class_level     text,
  academic_year   text
);

CREATE TABLE classroom.class_members (
  class_id        uuid NOT NULL REFERENCES classroom.classes(id) ON DELETE CASCADE,
  member_type     text NOT NULL CHECK (member_type IN ('teacher','learner')),
  member_id       uuid NOT NULL,
  guardian_approved boolean NOT NULL DEFAULT false,
  PRIMARY KEY (class_id, member_type, member_id)
);

CREATE TABLE classroom.assignments (
  id              uuid PRIMARY KEY,
  org_id          uuid NOT NULL,
  class_id        uuid NOT NULL REFERENCES classroom.classes(id),
  module          text NOT NULL CHECK (module IN ('studymate','techkids','examprep','olympiad','mindgames')),
  ref_id          uuid NOT NULL,                -- roadmap unit, lab, mock blueprint, quest world
  opens_at        timestamptz NOT NULL,
  due_at          timestamptz,
  created_by      uuid NOT NULL
);
```

### 5.13 `ai` (self-hosted AI usage)

```sql
CREATE TABLE ai.ai_conversations (
  id              uuid PRIMARY KEY,
  org_id          uuid NOT NULL,
  learner_pseudo_id uuid NOT NULL,              -- not the learner_id; mapping held in profiles
  feature         text NOT NULL,                -- 'tutor','hint','code_feedback','essay_feedback'
  context_ref     jsonb,                        -- skill/item/lab references
  model_deployment text NOT NULL,               -- e.g. 'tutor-llm@2027-01'
  created_at      timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE ai.ai_usage (
  id              uuid PRIMARY KEY,
  org_id          uuid NOT NULL,
  feature         text NOT NULL,
  model_deployment text NOT NULL,
  prompt_tokens   int NOT NULL,
  completion_tokens int NOT NULL,
  gpu_ms          int,
  cached          boolean NOT NULL DEFAULT false,
  created_at      timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE ai.ai_safety_events (
  id              uuid PRIMARY KEY,
  conversation_id uuid NOT NULL,
  stage           text NOT NULL CHECK (stage IN ('input','output')),
  category        text NOT NULL,
  action          text NOT NULL CHECK (action IN ('allowed','rewritten','blocked','escalated'))
);
```

### 5.14 `platform` (outbox, idempotency) and `audit`

```sql
CREATE TABLE platform.outbox (
  id              uuid PRIMARY KEY,
  aggregate_type  text NOT NULL,
  aggregate_id    uuid NOT NULL,
  event_type      text NOT NULL,                -- 'skill.mastered'
  event_version   smallint NOT NULL DEFAULT 1,
  payload         jsonb NOT NULL,
  org_id          uuid,
  occurred_at     timestamptz NOT NULL DEFAULT now(),
  published_at    timestamptz
);
CREATE INDEX outbox_unpublished ON platform.outbox (occurred_at) WHERE published_at IS NULL;

CREATE TABLE platform.inbox_dedup (                -- consumer idempotency
  consumer        text NOT NULL,
  event_id        uuid NOT NULL,
  processed_at    timestamptz NOT NULL DEFAULT now(),
  PRIMARY KEY (consumer, event_id)
);

CREATE TABLE platform.idempotency_keys (
  key             text NOT NULL,
  principal_id    uuid NOT NULL,
  request_hash    bytea NOT NULL,
  response_status int,
  response_body   jsonb,
  expires_at      timestamptz NOT NULL,
  PRIMARY KEY (principal_id, key)
);

CREATE TABLE audit.audit_log (
  id              uuid NOT NULL,
  at              timestamptz NOT NULL DEFAULT now(),
  actor_type      text NOT NULL,                -- 'user','learner','staff','system'
  actor_id        uuid,
  org_id          uuid,
  action          text NOT NULL,                -- 'consent.revoke','learner.export','admin.refund'
  target_type     text, target_id uuid,
  ip_hash         bytea,
  details         jsonb,
  PRIMARY KEY (id, at)
) PARTITION BY RANGE (at);
-- The app role has INSERT only on audit.audit_log; no UPDATE/DELETE grants.
```

---

## 6. Multi-tenant isolation (Row-Level Security)

The application authorises every request first (ReBAC via OpenFGA). RLS is the **second line of defence**, so a bug in a query can't leak another tenant's data.

```sql
-- Set per transaction by the API (from the verified token), never from client input:
--   SET LOCAL app.org_ids = '{<org uuid>,<org uuid>}';   -- orgs the principal may access
--   SET LOCAL app.learner_ids = '{...}';                  -- for learner principals

ALTER TABLE studymate.mastery_states ENABLE ROW LEVEL SECURITY;
ALTER TABLE studymate.mastery_states FORCE ROW LEVEL SECURITY;

CREATE POLICY tenant_isolation ON studymate.mastery_states
  USING      (org_id = ANY (current_setting('app.org_ids')::uuid[]))
  WITH CHECK (org_id = ANY (current_setting('app.org_ids')::uuid[]));
```

- A learner linked to a household **and** a school has rows under the household `org_id`. The school sees them only through `classroom.class_members` + consent `school_share:<org>`, enforced by the policy engine and a dedicated read path.
- Service roles: `app_<module>` (RLS enforced), `app_migrator` (DDL only, used in CI/CD), `app_analytics_ro` (replicas, no PII columns via views), `staff_support` (audited, break-glass).
- PgBouncer runs in **transaction mode**, so tenancy settings use `SET LOCAL` inside each transaction.

---

## 7. Indexing and partitioning

| Table | Strategy | Reason |
|---|---|---|
| `studymate.attempts`, `audit.audit_log`, `ai.ai_usage`, `notifications.deliveries` | **Monthly range partitions** (pg_partman); drop or archive old partitions to S3 (Parquet) | Highest write volume; cheap retention |
| `mindgames.games` | Monthly partitions after 10M rows | Game history grows fast |
| `content.items` | GIN on `skill_ids` and `exam_tags`; partial index on `status = 'published'` | Adaptive item selection |
| `studymate.mastery_states` | PK `(learner_id, skill_id)` + `(learner_id, next_review_at)` | Due-review queue per learner |
| `mindgames.ratings` | `(pool, rating DESC)` | Leaderboard snapshots and matchmaking bands |
| `billing.entitlements` | `(org_id, feature, expires_at)`; expired rows purged nightly | Entitlement checks on cache miss |
| `platform.outbox` | Partial index on unpublished | Relay polling stays O(pending) |

Rules: every FK column is indexed; `EXPLAIN` plans for hot queries are checked in CI on a seeded dataset; `pg_stat_statements` is reviewed weekly.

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
| `bull:{queue}:*` | BullMQ | — | Background jobs |
| `streak:{learnerId}` | hash | 48 h | Hot streak state (ledger in PG) |

Redis runs in cluster mode with AOF persistence. Losing Redis can never lose a learner's progress, because Postgres or the event stream always holds the durable copy.

---

## 9. ClickHouse analytics model

```sql
CREATE TABLE analytics.learning_events
(
  event_id        UUID,
  event_time      DateTime64(3, 'UTC'),
  org_id          UUID,
  learner_pseudo  UUID,                 -- pseudonymous id; no names/emails in analytics
  band            LowCardinality(String),
  country         LowCardinality(FixedString(2)),
  module          LowCardinality(String),   -- studymate | techkids | examprep | olympiad | mindgames
  verb            LowCardinality(String),   -- attempted | completed | mastered | played | won ...
  object_type     LowCardinality(String),
  object_id       String,
  skill_ids       Array(UUID),
  success         Nullable(UInt8),
  score           Nullable(Float32),
  duration_ms     Nullable(UInt32),
  device_class    LowCardinality(String),
  network_type    LowCardinality(String),
  props           String                  -- JSON
)
ENGINE = MergeTree
PARTITION BY toYYYYMM(event_time)
ORDER BY (org_id, learner_pseudo, event_time)
TTL event_time + INTERVAL 36 MONTH;
```

Materialised views feed: daily learner activity, skill mastery curves, item statistics (p-value, discrimination, which feed IRT calibration), cohort retention, school dashboards, and AI usage cost per tenant.

---

## 10. Vector store for self-hosted AI

A **separate PostgreSQL instance** with `pgvector`, so AI load never competes with OLTP.

```sql
CREATE TABLE rag.chunks (
  id              uuid PRIMARY KEY,
  source_type     text NOT NULL,          -- 'lesson','item_solution','glossary','help'
  source_id       uuid NOT NULL,
  source_version  int NOT NULL,
  framework_code  text,
  band            text NOT NULL,
  subject         text,
  language        text NOT NULL,
  content         text NOT NULL,
  embedding       vector(1024) NOT NULL,  -- dimension matches the self-hosted embedding model
  embedding_model text NOT NULL           -- re-embed when the model changes
);
CREATE INDEX chunks_hnsw ON rag.chunks USING hnsw (embedding vector_cosine_ops);
CREATE INDEX chunks_filter ON rag.chunks (band, subject, language);
```

- Only **approved, published content** is embedded. Learner conversations are **never** embedded into the shared index.
- Re-embedding is a batch job keyed by `embedding_model`, so models can be swapped safely.
- Also holds `rag.prompt_templates` (versioned prompts) and `rag.eval_runs` (eval results per model deployment).

---

## 11. Object storage layout

```
s3://iqb-media-{env}/            public via CDN (signed URLs for premium)
  lessons/{lessonId}/{version}/hls/{rendition}/...
  items/{itemId}/{version}/...
s3://iqb-private-{env}/          private, KMS-encrypted
  submissions/{orgId}/{learnerId}/{submissionId}/...
  labruns/{orgId}/{learnerId}/{runId}.tar.zst
  games/{yyyy}/{mm}/{gameId}.pgn|.json
  certificates/{orgId}/{certificateId}.pdf
  exports/{orgId}/{requestId}.zip      (expires in 7 days)
s3://iqb-packs-{env}/            signed offline content packs
  {framework}/{classLevel}/{subject}/{packVersion}.pack
s3://iqb-models-{env}/           self-hosted AI model weights (private, no public access)
  {modelName}/{revision}/...
s3://iqb-backups-{env}/          WAL archives, snapshots, partition archives (Parquet)
```

Every object key that belongs to a learner starts with `{orgId}/{learnerId}`, so erasure is a prefix delete.

---

## 12. Migrations, HA, backup and scaling path

**Migrations**
- Tool: Prisma Migrate or Drizzle Kit, with SQL files reviewed in PRs.
- **Expand → migrate → contract** for every breaking change (add a column, backfill, switch reads, drop later). No long locks: `CREATE INDEX CONCURRENTLY`, batched backfills.
- Migrations run as a separate CI/CD job using the `app_migrator` role before the app deploys.

**High availability and backup**
- RDS/Aurora PostgreSQL **Multi-AZ**, automated failover.
- PITR with 14–35 day retention; daily snapshots copied to the DR region (af-south-1).
- RPO ≤ 15 min, RTO ≤ 4 h; quarterly restore drill into an isolated account.

**Scaling path**

| Stage | Trigger | Action |
|---|---|---|
| 1 | Launch | One primary + 1 replica, PgBouncer, partitioned hot tables |
| 2 | Replica lag or read load > 60% | Add replicas; route dashboards/reports/exports to replicas |
| 3 | Analytics queries on PG | Move all reporting to ClickHouse read models |
| 4 | Write hotspot in one module | Move that module's schema to **its own Postgres cluster** (possible because there are no cross-schema FKs) |
| 5 | Very large tenants or residency contracts | Dedicated cluster per region (`organizations.data_region`) with a global routing directory |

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

**Erasure flow:** guardian request → `learner.erasure_requested` event → each module deletes or anonymises its rows (keyed by `learner_id`) and confirms → object storage prefix delete → ClickHouse rows are re-keyed to a tombstone pseudo-id → completion recorded in `audit.audit_log`.

**Residency:** `organizations.data_region` decides where a tenant's data lives. Default is the primary region. A Nigeria-hosted cluster (local data centre) can be added for schools or government contracts that require it. Because AI is self-hosted (see ARCHITECTURE.md §11), AI processing can follow the same region rule.
