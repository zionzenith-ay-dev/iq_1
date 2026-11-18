# IQSkool — Tracking Plan

> Owner: Data lead · Last reviewed: 2026-11-18 · Status: Current
> Purpose: every analytics event, its properties and owner; KPIs; experiments. Related: [DATABASE.md §9](./DATABASE.md) · [OPERATIONS.md P7](./OPERATIONS.md) · [value-pathways.md](./value-pathways.md)

## 1. Rules

Event names `object_action` (snake_case). First-party only (`POST /api/v1/events` + server-side events); **no third-party trackers on learner pages**; pseudonymous IDs; no names, emails or free text in properties; unknown events rejected.

Required properties on every event: `event_id`, `event_time`, `org_id`, `subject_pseudo_id`, `role`, `band`, `country`, `module`, `device_class`, `network_type`, `app_version`.

## 2. Events

| Event | When | Extra properties | Owner |
|---|---|---|---|
| `account_registered` | Adult registers | `role`, `method` | Growth |
| `child_added` | Guardian adds a child | `level` | Growth |
| `consent_granted` | Consent recorded | `scope`, `method` | DPO |
| `checkout_started` / `payment_succeeded` / `payment_failed` | Billing | `plan_code`, `tenure`, `method`, `amount_minor` | Finance |
| `diagnostic_completed` | StudyMate | `subject`, `items`, `level` | Product |
| `lesson_completed` | StudyMate | `lesson_id`, `duration_ms` | Product |
| `practice_session_completed` | StudyMate | `items`, `correct`, `hints_used` | Product |
| `skill_mastered` | StudyMate | `skill_code` | Product |
| `lab_run` / `project_submitted` | TechKids | `course`, `runtime`, `verdict` | Product |
| `mock_completed` | ExamPrep | `exam`, `score_pct` | Product |
| `game_finished` | MindGames | `title`, `mode`, `result` | Product |
| `contest_entered` / `contest_completed` | Olympiad | `contest_kind`, `subject` | Events |
| `resource_assigned` / `lesson_plan_created` / `report_comments_approved` | EdNet | `ai_assisted`, `minutes_saved` | EdNet |
| `cpd_course_completed` / `credential_issued` | EdNet | `course`, `hours` | EdNet |
| `weekly_report_opened` | Parent | `channel` | Growth |
| `ai_request` | AI gateway (server) | `feature`, `model_deployment`, `tokens`, `cached` | ML |
| `offline_sync_completed` | PWA | `events`, `duplicates` | Tech |
| `resource_opened` / `resource_read_progress` | Resource Hub | `item`, `category`, `ownership`, `percent` | Product |
| `affiliate_link_clicked` | Resource Hub (server, adults only) | `item`, `partner` (no child data) | Growth |
| `contact_submitted` / `school_demo_requested` | Public site (server) | `topic` | Growth |

## 3. Key definitions

| Metric | Definition |
|---|---|
| **North star** | Weekly active learners with ≥ 1 `practice_session_completed` |
| Activation | Learner completes diagnostic + first practice session within 24 h of being added |
| Retention | Household active in week N after sign-up |
| Free → paid | Households with `payment_succeeded` within 30 days of registration |
| Teacher weekly active | Teachers with ≥ 1 EdNet action in the week |

## 4. Dashboards

Executive, product and growth, learning impact, EdNet, revenue, AI cost — built from `an_*` summary tables on a replica.

## 5. Experiments

| Field | Value |
|---|---|
| Hypothesis | e.g. "Showing the weekly report preview at sign-up raises activation" |
| Metric / guardrails | Primary metric; guardrails (churn, safety reports) |
| Variants and split | Feature-switch-based A/B helper |
| Sample size and dates | Calculated before start |
| Result and decision | Recorded after readout |

No experiments that change safety, consent or pricing for children without DPO and DSL approval.
