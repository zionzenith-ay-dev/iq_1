# IQSkool — API Reference

> Owner: Tech lead · Last reviewed: 2026-11-19 · Status: Current
> Purpose: API surfaces, request pipeline, authentication, conventions, endpoint catalogue, realtime protocol, webhooks and lifecycle. Developer how-to: [api-guide.md](./api-guide.md); contract: [openapi.yaml](./openapi.yaml). Related: [ARCHITECTURE.md](./ARCHITECTURE.md) · [auth-guide.md](./auth-guide.md) · [security.md](./security.md)

> Companion to [ARCHITECTURE.md](./ARCHITECTURE.md) · dev timeline: [a0_dev.md](./a0_dev.md) and [DATABASE.md](./DATABASE.md). This document defines the API surfaces, request pipeline, authentication, conventions, endpoint catalogue, realtime protocol, webhooks and API lifecycle.

---

## Contents

1. [API surfaces](#1-api-surfaces)
2. [Request pipeline](#2-request-pipeline)
3. [Authentication and tokens](#3-authentication-and-tokens)
4. [Authorization model](#4-authorization-model)
5. [Conventions](#5-conventions)
6. [Errors](#6-errors)
7. [Rate limits and quotas](#7-rate-limits-and-quotas)
8. [Endpoint catalogue](#8-endpoint-catalogue)
9. [Realtime API (WebSocket and SSE)](#9-realtime-api)
10. [Internal self-hosted AI API](#10-internal-self-hosted-ai-api)
11. [Webhooks (inbound and outbound)](#11-webhooks)
12. [Event contracts](#12-event-contracts)
13. [API lifecycle, versioning and SDKs](#13-api-lifecycle-versioning-and-sdks)
14. [Worked examples](#14-worked-examples)

---

## 1. API surfaces

```mermaid
flowchart TB
  subgraph Clients
    W[Web PWA]
    M[Android wrapper - TWA]
    A[Admin / Authoring]
    P[Partner systems<br/>schools, LMS, SIS]
    PSP[Paystack / Flutterwave / Stripe]
  end

  CF[Cloudflare edge<br/>TLS, WAF, bot mgmt, DDoS, cache]
  ALB[Load balancer]
  GW[Nginx + PHP-FPM 8.3<br/>includes/bootstrap.php: authn, rate limit,<br/>idempotency, tenancy context]

  subgraph Backends["PHP application (one codebase)"]
    CORE[public/api/v1/*]
    ADMIN[public/admin/api/v1/*<br/>staff only]
    PART[public/api/partner/v1/*]
    WH[public/webhooks/*]
    RT[realtime /ws<br/>PHP Workerman]
    AI[AI gateway /internal/ai/v1<br/>PHP, private network only]
  end

  W & M --> CF --> ALB --> GW --> CORE
  W & M -. WebSocket .-> CF -.-> RT
  A --> CF --> ALB --> GW --> ADMIN
  P --> CF --> ALB --> GW --> PART
  PSP --> CF --> ALB --> WH
  CORE --> AI
```

All JSON endpoints are plain PHP files under `public/api/` (no framework). In this document, endpoint paths written as `/v1/...` live under **`https://iqskool.com/api/v1/...`**.

| Surface | Base path / host | Consumers | Auth | Format |
|---|---|---|---|---|
| **App API (web)** | `https://iqskool.com/api/v1` | In-page JS on server-rendered pages, PWA offline sync | Secure session cookie + `X-CSRF-Token` header | REST/JSON, OpenAPI 3.1 |
| **App API (token)** | `https://iqskool.com/api/v1` | Android wrapper background sync, scripts of adult users | Opaque bearer token (hashed, prefixed, scoped, expiring) | REST/JSON |
| **Admin API** | `https://iqskool.com/admin/api/v1` | Admin pages, Authoring Studio, Game Master console | Staff session + 2FA + IP allow-list | REST/JSON |
| **Partner API** | `https://iqskool.com/api/partner/v1` | Schools, LMS, SIS, resellers (phase 3) | OAuth2 client credentials → opaque partner token, scoped per org | REST/JSON, OneRoster, LTI 1.3 |
| **Realtime** | `wss://rt.iqskool.com/ws` | Chess, word game, Q-Maths duels, live contests | Short-lived room ticket | WebSocket (JSON) |
| **Server-Sent Events** | `https://iqskool.com/api/v1/stream` | Notifications, live dashboards, AI token streaming | Session cookie | SSE |
| **Inbound webhooks** | `https://iqskool.com/webhooks/{provider}` | Payment and messaging providers | Provider signature | Provider JSON |
| **Outbound webhooks** | Customer URLs | Schools / partners | HMAC-SHA256 signature | JSON events |
| **Internal AI API** | `https://ai-gateway.internal/internal/ai/v1` | PHP app and workers only | mTLS + service token | REST/JSON + SSE |
| **Domain events** | `sys_outbox` table → PHP listeners | Internal modules and workers | Database | JSON (versioned payloads) |

**Gateway implementation:** there is no separate gateway product. Every endpoint file starts with `require __DIR__.'/../../includes/bootstrap.php'` and calls the same small helpers (`api_auth()`, `api_rate_limit()`, `api_idempotency()`, `api_validate()`, `api_json()`), so every request follows the pipeline below. Nginx adds request size limits and TLS; Cloudflare adds WAF and bot protection.

---

## 2. Request pipeline

Every App, Admin and Partner request goes through these stages in order:

| # | Stage | What it does |
|---|---|---|
| 1 | **Edge (Cloudflare)** | TLS 1.3, WAF rules (OWASP CRS), bot score, geo headers (`CF-IPCountry`), cache for public GETs (catalogue, marketing) |
| 2 | **Request ID & tracing** | Assigns `X-Request-Id`; starts an OpenTelemetry span; propagates `traceparent` |
| 3 | **Authentication** | Session cookie (+ CSRF header for writes), or opaque bearer token looked up by hash, or partner token, or webhook signature |
| 4 | **Tenancy context** | Resolves principal → allowed `org_ids` / `learner_ids`; stored for the request and used by the tenant-scoped query helpers (DATABASE.md §6) |
| 5 | **Rate limiting** | Per IP, per principal, per org, per route class (Redis sliding window) |
| 6 | **Idempotency** | For `POST` with `Idempotency-Key`: replay the stored response, or reject on mismatched body |
| 7 | **Validation** | `api_validate()` with a rules array per endpoint (types, required, lengths, enums) → `400` problem+json on failure |
| 8 | **Authorization** | Policy check (role + relationship + entitlement + consent), see §4 |
| 9 | **Handler** | Application use case inside the owning module |
| 10 | **Response shaping** | Serialise with public IDs, set `ETag`, `Cache-Control`, rate-limit headers |
| 11 | **Audit** | Sensitive actions written to `audit.audit_log` |

---

## 3. Authentication and tokens

### 3.1 Flows by actor

The sign-in flows as built for the web (and their rules) are canonical in [auth-guide.md](./auth-guide.md); the security controls in [security.md](./security.md). This table is the API view of the same flows (D-12).

| Actor | Flow | Endpoint(s) |
|---|---|---|
| Guardian / teacher (email) | Password (Argon2id) → optional TOTP | `POST /v1/auth/login`, `POST /v1/auth/mfa/verify` |
| Guardian (phone) | OTP via SMS or WhatsApp | `POST /v1/auth/otp/start`, `POST /v1/auth/otp/verify` |
| Guardian (social) | OIDC with Google and LinkedIn (verified ID tokens), OAuth with Facebook (`appsecret_proof`); Apple later | `GET /v1/auth/oidc/{provider}/start`, `GET /v1/auth/oidc/{provider}/callback` |
| Learner on a family device | Device trusted by guardian → pick profile → PIN / picture password | `POST /v1/auth/learner/pin-login` (requires `device_token`) |
| Learner in a classroom | Class join code → picture password | `POST /v1/auth/learner/class-login` |
| Learner 13+ (own login) | Username + password, or school SSO | `POST /v1/auth/learner/login`, `GET /v1/auth/sso/{school}/start` |
| Staff | Password + authenticator-app 2FA (TOTP, built); corporate SSO + hardware keys later | Admin host only |
| Partner system | OAuth2 client credentials | `POST /partner/oauth/token` |

### 3.2 Sessions and tokens

| Credential | Lifetime | Storage | Notes |
|---|---|---|---|
| Web session (PHP session in Redis) | 30 days sliding for adults "remember me", 12 h for learners, 8 h for staff | httpOnly, Secure, SameSite=Lax cookie | ID rotated on sign-in and privilege change; revocable from the parent dashboard and account page |
| CSRF token | Per session | Hidden form field / `X-CSRF-Token` header | Required on every POST, PUT, PATCH, DELETE |
| Device token | 180 days | httpOnly cookie on the trusted family device | Lets learners sign in with a PIN on a device the guardian trusted (`acc_devices`) |
| App token (adults) | 90 days | Android wrapper secure storage | Opaque, prefixed (`iqs_…`), stored as SHA-256 hash in `acc_api_tokens`; scopes; never issued to learners under 13 |
| Room ticket | 60 s, single use | Memory | Exchanged for a WebSocket join |
| Partner token | 1 hour | Partner's server | Issued by OAuth2 client credentials; scopes such as `roster:read`, `results:read` |

The session holds the principal (`user` or `learner`), organisation IDs, age band and role. Entitlements and consents are **not** cached in the session (they change too often); they're checked against the Redis cache on each request.

---

## 4. Authorization model

A request is allowed only when **all four checks pass**:

| Check | Question | Source |
|---|---|---|
| **Role** (RBAC) | Is this kind of principal allowed this action at all? | Token `typ` + `tenancy.memberships.role` |
| **Relationship** (ReBAC) | Is the principal related to this resource? (guardian *of* learner, teacher *of* class *containing* learner) | OpenFGA tuples |
| **Entitlement** | Has the org/learner paid for this feature? | `billing.entitlements` (Redis cache) |
| **Consent / safety** | Has the guardian consented to this feature, and does the age band allow it? | `consent.consents` + band feature flags |

Example OpenFGA model fragment:

```
type learner
  relations
    define guardian: [user]
    define org_member: [organization#member]
    define teacher: [class#teacher] via enrolled_in
    define can_view_progress: guardian or teacher or self
    define can_manage: guardian
```

Resulting HTTP behaviour:

| Situation | Status | Error code |
|---|---|---|
| No / invalid token | `401` | `auth.unauthenticated` |
| Authenticated but not related to the resource | `404` (don't reveal it exists) | `resource.not_found` |
| Related, but role not allowed | `403` | `auth.forbidden` |
| Feature not in plan | `402` | `billing.entitlement_required` (includes upgrade options) |
| Guardian consent missing | `403` | `consent.required` (includes the consent scope) |
| Blocked by age band | `403` | `safety.band_restricted` |

---

## 5. Conventions

| Topic | Rule |
|---|---|
| **Style** | Resource-oriented REST. Plural nouns: `/learners/{id}/roadmaps`. Actions that aren't CRUD use a sub-resource verb: `POST /cbt-sessions/{id}/submit`. |
| **Naming** | Paths: `kebab-case`. JSON fields: `camelCase`. Enum values: `snake_case`. |
| **IDs** | Prefixed public IDs: `usr_`, `lrn_`, `org_`, `cls_`, `crs_`, `itm_`, `cbt_`, `ctst_`, `game_`, `sub_`, `inv_`. Opaque to clients. |
| **Versioning** | Major version in the path (`/v1`). Additive changes don't bump the version. Breaking changes need `/v2` and a 12-month overlap. |
| **Dates** | RFC 3339 UTC (`2026-11-17T09:30:00Z`). Calendar dates as `YYYY-MM-DD`. |
| **Money** | `{ "amountMinor": 450000, "currency": "NGN", "formatted": "₦4,500" }` |
| **Localisation** | `Accept-Language` (e.g. `yo-NG, en;q=0.8`) chooses content language; localised fields are returned resolved, not as all-language maps. |
| **Pagination** | Cursor based: `?limit=20&cursor=…` → `{ "data": [...], "nextCursor": "…", "hasMore": true }`. Max `limit` 100. |
| **Filtering & sorting** | `?filter[tier]=pro&filter[minAge][lte]=12&sort=-createdAt` |
| **Sparse fields / expand** | `?fields=id,title,tier` and `?expand=course,skills` (bounded allowlist per resource) |
| **Concurrency** | `ETag` on GET; `If-Match` required on `PATCH`/`PUT` of contended resources (roadmaps, project boards, subscriptions) → `412` on conflict |
| **Idempotency** | `Idempotency-Key: <uuid>` **required** on `POST` for checkout, payments, submissions, contest entries, CBT submit; keys kept for 24 h |
| **Caching** | Public catalogue: `Cache-Control: public, max-age=300, stale-while-revalidate=600`. Personal data: `private, no-store`. |
| **Compression** | Brotli/gzip at Nginx/Cloudflare; content packs are pre-compressed files in object storage |
| **Offline sync** | Batch endpoint accepts client-timestamped, client-ID'd events; server dedupes by client ID (see `POST /v1/sync/batches`) |
| **Deprecation** | `Deprecation` and `Sunset` headers plus a changelog entry |

Standard single-resource response:

```json
{
  "data": { "id": "crs_01JCZ...", "type": "course", "title": "Python for Kids", "tier": "elite" },
  "meta": { "requestId": "req_7f3a..." }
}
```

---

## 6. Errors

All errors use **RFC 9457 `application/problem+json`** with a stable machine-readable `code`:

```json
{
  "type": "https://docs.iqskool.com/errors/billing.entitlement_required",
  "title": "This feature needs a higher plan",
  "status": 402,
  "code": "billing.entitlement_required",
  "detail": "Data Science is part of the Genius tier.",
  "instance": "/v1/techkids/courses/crs_01JCZ.../enrollments",
  "requestId": "req_7f3a...",
  "upgradeOptions": [{ "product": "plan.genius", "priceId": "pri_01J..." }]
}
```

| Status | When | Example codes |
|---|---|---|
| 400 | Validation failed | `validation.failed` (with `errors[]` per field) |
| 401 | Not authenticated | `auth.unauthenticated`, `auth.token_expired` |
| 402 | Plan doesn't include the feature | `billing.entitlement_required`, `ai.quota_exhausted` |
| 403 | Not allowed | `auth.forbidden`, `consent.required`, `safety.band_restricted` |
| 404 | Not found / not visible | `resource.not_found` |
| 409 | State conflict | `cbt.already_submitted`, `contest.not_open`, `game.not_your_turn` |
| 412 | ETag mismatch | `concurrency.precondition_failed` |
| 422 | Semantically invalid | `idempotency.key_reused`, `roadmap.cycle_detected` |
| 429 | Rate limited | `rate_limit.exceeded` (with `Retry-After`) |
| 503 | Temporary overload (e.g. AI capacity) | `ai.capacity_unavailable` (client falls back to pre-authored hints) |

User-facing messages are localised by `Accept-Language`; `code` never changes.

---

## 7. Rate limits and quotas

Headers on every response: `RateLimit-Limit`, `RateLimit-Remaining`, `RateLimit-Reset` (IETF draft standard).

| Route class | Free | Pro (and each child on Family / Family Plus) | Elite | Genius | School (per learner) |
|---|---|---|---|---|---|
| General app API (req/min per learner) | 120 | 300 | 300 | 600 | 300 |
| Auth endpoints (per IP / 15 min) | 20 | 20 | 20 | 20 | 50 |
| Lab runs on server runner (per day) | 0 (browser only) | 50 | 200 | 1,000 | 200 |
| AI tutor messages (per learner / day) | 5 | 40 | 100 | 250 | 60 |
| AI hints (per learner / day) | 10 | 100 | 200 | unlimited (fair use) | 100 |
| Matchmaking tickets (per min) | 10 | 10 | 10 | 10 | 10 |
| Partner API (req/min per client) | — | — | — | — | 600 |

**EdNet (educator plans):** EdNet basic (free): 5 AI drafts/day, 3 resource downloads/day; **Teacher Pro (₦5,000/month)**: 100 AI drafts/day, unlimited resources; **School plan (₦3,500 per learner per year)**: its teachers get Teacher Pro limits plus a class-batch allowance for report comments.

The numbers are starting points and are stored as entitlement limits (`billing.entitlements.limits`), so they change without a deploy. AI quotas map directly to self-hosted GPU capacity (ARCHITECTURE.md §11).

---

## 8. Endpoint catalogue

Roles: **G** guardian · **L** learner · **T** teacher · **S** school admin · **TU** tutor · **E** educator · **AP** appraiser · **P** public (no auth) · **ST** staff.

### 8.1 Identity and session

| Method | Path | Purpose | Roles |
|---|---|---|---|
| POST | `/v1/auth/signup` | Create guardian/teacher account | P |
| POST | `/v1/auth/login` | Email + password login | P |
| POST | `/v1/auth/otp/start` · `/v1/auth/otp/verify` | Phone OTP (SMS / WhatsApp) | P |
| POST | `/v1/auth/mfa/verify` | Second factor | G, T, S |
| POST | `/v1/auth/app-tokens` | Issue an app token for the Android wrapper (adults only) | G, T, S |
| POST | `/v1/auth/logout` | Revoke current session | any |
| POST | `/v1/devices` | Trust this device for learner PIN login | G |
| POST | `/v1/auth/learner/pin-login` | Learner PIN / picture login on trusted device | P (+device token) |
| POST | `/v1/auth/learner/class-login` | Class code + picture password | P |
| GET | `/v1/me` | Current principal, orgs, band, flags | any |
| GET / DELETE | `/v1/me/sessions` · `/v1/me/sessions/{id}` | List / revoke sessions | G, T, S |

### 8.2 Organisations, learners and consent

| Method | Path | Purpose | Roles |
|---|---|---|---|
| GET / PATCH | `/v1/orgs/{orgId}` | Household / school details | G, S |
| GET / POST | `/v1/orgs/{orgId}/members` | Members and invitations | G, S |
| GET / POST | `/v1/orgs/{orgId}/learners` | List / add child profiles | G, S |
| GET / PATCH / DELETE | `/v1/learners/{learnerId}` | Profile, band override, delete | G (S for school-owned) |
| PUT | `/v1/learners/{learnerId}/curriculum` | Country, framework, class, exam targets | G, T, L(13+) |
| PUT | `/v1/learners/{learnerId}/pin` | Set / reset learner PIN | G |
| PUT | `/v1/learners/{learnerId}/wellbeing` | Screen-time limits, bedtime, chat settings | G |
| GET | `/v1/learners/{learnerId}/consents` | Consent status by scope | G |
| POST | `/v1/learners/{learnerId}/consents` | Grant consent (scope, policy version, verification) | G |
| DELETE | `/v1/learners/{learnerId}/consents/{scope}` | Revoke consent | G |
| POST | `/v1/learners/{learnerId}/exports` | Data export request (async) | G |
| POST | `/v1/learners/{learnerId}/erasure` | Erasure request (async, confirmed by OTP) | G |
| POST | `/v1/join-codes/{code}/redeem` | Link learner to a class/school (guardian approves) | G, L |

### 8.3 Catalogue and billing

| Method | Path | Purpose | Roles |
|---|---|---|---|
| GET | `/v1/catalog/plans?region=NG` | Plans with regional prices and tenure discounts | P |
| GET | `/v1/catalog/courses?tier=&minAge=&q=` | TechKids course catalogue | P |
| POST | `/v1/billing/checkout-sessions` | Start checkout (provider chosen by region / method) | G, S |
| GET | `/v1/billing/subscriptions` | Current subscriptions | G, S |
| PATCH | `/v1/billing/subscriptions/{id}` | Upgrade / downgrade / cancel at period end | G, S |
| GET | `/v1/billing/invoices` · `/v1/billing/invoices/{id}/pdf` | Invoices and receipts | G, S |
| GET | `/v1/billing/payment-methods` | Saved methods (provider tokens only) | G, S |
| GET | `/v1/entitlements?learnerId=` | What this learner can access | G, L, S |
| POST | `/v1/billing/school-quotes` | Seat licence quote / PO | S |

### 8.4 Learner home and cross-module

| Method | Path | Purpose | Roles |
|---|---|---|---|
| GET | `/v1/learners/{id}/home` | Ranked feed: due reviews, next roadmap step, quests, contests, streak | L, G |
| GET | `/v1/learners/{id}/progress?module=&from=&to=` | Progress summary across modules | L, G, T |
| GET | `/v1/learners/{id}/rewards` | XP, level, coins, badges, streak | L, G |
| GET | `/v1/leaderboards/{scope}?period=week` | Class / league / school leaderboards | L, T |
| POST | `/v1/sync/batches` | Offline event batch upload (attempts, quest progress, lesson completion) | L |
| GET | `/v1/content-packs?framework=&class=&subject=` | Offline packs available + signed download URLs | L |

### 8.5 StudyMate

| Method | Path | Purpose | Roles |
|---|---|---|---|
| POST | `/v1/studymate/diagnostics` | Start an adaptive placement test | L |
| POST | `/v1/studymate/diagnostics/{id}/answers` | Answer; returns next item or result | L |
| GET | `/v1/studymate/learners/{id}/roadmaps` | Active roadmaps | L, G, T |
| POST | `/v1/studymate/learners/{id}/roadmaps` | Generate / assign a roadmap (goal) | L, T |
| PATCH | `/v1/studymate/roadmaps/{id}/steps/{position}` | Mark step done / skip | L |
| GET | `/v1/studymate/lessons/{id}` | Lesson content (version-pinned) | L |
| POST | `/v1/studymate/practice-sessions` | Start practice (mode: practice / review) | L |
| GET | `/v1/studymate/practice-sessions/{id}/next-item` | Next adaptive item | L |
| POST | `/v1/studymate/practice-sessions/{id}/answers` | Submit answer; returns feedback + mastery delta | L |
| POST | `/v1/studymate/items/{id}/hints` | Next hint on the hint ladder (pre-authored first, then self-hosted AI) | L |
| GET | `/v1/studymate/learners/{id}/mastery?subject=` | Skill mastery heatmap | L, G, T |

### 8.6 TechKids

| Method | Path | Purpose | Roles |
|---|---|---|---|
| GET | `/v1/techkids/courses/{id}` | Course detail, modules, projects | P, L |
| POST | `/v1/techkids/courses/{id}/enrollments` | Enrol learner (entitlement check) | L, G |
| GET | `/v1/techkids/exercises/{id}` | Exercise spec, starter code, visible tests | L |
| POST | `/v1/techkids/exercises/{id}/runs` | Run on server runner (async → `runId`) | L |
| GET | `/v1/techkids/runs/{runId}` | Run status, output, test results | L |
| POST | `/v1/techkids/exercises/{id}/submissions` | Graded submission (re-run server-side) | L |
| GET / POST | `/v1/techkids/projects` | List / create project | L |
| PATCH | `/v1/techkids/projects/{id}/board` | Move Kanban tasks (`If-Match`) | L |
| POST | `/v1/techkids/projects/{id}/submissions` | Submit milestone for review | L |
| POST | `/v1/techkids/submissions/{id}/reviews` | Tutor / teacher review | T, TU |
| GET | `/v1/techkids/learners/{id}/portfolio` | Portfolio items | L, G |
| PATCH | `/v1/techkids/portfolio/{itemId}` | Change visibility (public needs guardian) | L, G |
| GET | `/v1/public/portfolios/{handle}` | Public portfolio page (approved items only) | P |
| POST | `/v1/techkids/code-feedback` | Self-hosted AI feedback on code | L (10+) |

### 8.7 ExamPrep

| Method | Path | Purpose | Roles |
|---|---|---|---|
| GET | `/v1/examprep/exams?country=NG` | Supported exams and subjects | P, L |
| GET | `/v1/examprep/blueprints?exam=JAMB-UTME` | Mock templates | L, T |
| POST | `/v1/examprep/cbt-sessions` | Create a CBT session (frozen item order) | L, T (scheduled) |
| POST | `/v1/examprep/cbt-sessions/{id}/start` | Start timer (server-authoritative) | L |
| GET | `/v1/examprep/cbt-sessions/{id}` | State, remaining time, navigator | L |
| PUT | `/v1/examprep/cbt-sessions/{id}/responses/{itemId}` | Save / change answer (autosave, idempotent) | L |
| POST | `/v1/examprep/cbt-sessions/{id}/submit` | Submit (Idempotency-Key required) | L |
| GET | `/v1/examprep/cbt-sessions/{id}/report` | Score, section breakdown, gap analysis | L, G, T |
| POST | `/v1/examprep/cbt-sessions/{id}/remediate` | Add weak skills to StudyMate roadmap | L |
| GET | `/v1/examprep/learners/{id}/predictions` | Predicted scores with confidence band | L, G |

### 8.8 Olympiad

| Method | Path | Purpose | Roles |
|---|---|---|---|
| GET | `/v1/olympiad/contests?subject=&division=&region=` | Upcoming / live / past contests | P, L |
| GET | `/v1/olympiad/challenges/daily` | Today's challenge | L |
| POST | `/v1/olympiad/contests/{id}/registrations` | Register (individual or team) | L, G, T |
| POST | `/v1/olympiad/contests/{id}/enter` | Enter live contest → room ticket | L |
| POST | `/v1/olympiad/contests/{id}/submissions` | Submit answer / program (Idempotency-Key) | L |
| GET | `/v1/olympiad/contests/{id}/leaderboard` | Leaderboard (frozen near the end) | P, L |
| GET | `/v1/olympiad/learners/{id}/ratings` | Ratings per subject | L, G |
| GET | `/v1/olympiad/certificates/{id}` | Certificate PDF | L, G |
| GET | `/v1/public/certificates/{code}/verify` | Public certificate verification | P |
| GET / POST | `/v1/olympiad/teams` | School teams | T, S |

### 8.9 MindGames

| Method | Path | Purpose | Roles |
|---|---|---|---|
| GET | `/v1/mindgames/titles` | Chess, Words, Q-Code, Q-Maths, Q-Lang + availability by band | L |
| POST | `/v1/mindgames/matchmaking/tickets` | Join queue (title, mode, time control) | L |
| DELETE | `/v1/mindgames/matchmaking/tickets/{id}` | Leave queue | L |
| POST | `/v1/mindgames/games` | Create game vs AI or private challenge (class friend) | L |
| POST | `/v1/mindgames/games/{id}/ticket` | Get WebSocket room ticket | L |
| GET | `/v1/mindgames/games/{id}` | Game record (PGN / move log after the game ends) | L, G |
| GET | `/v1/mindgames/learners/{id}/ratings` | Ratings per pool | L, G |
| GET | `/v1/mindgames/chess/puzzles/daily` · `POST …/puzzles/{id}/attempts` | Daily puzzle and attempt | L |
| GET / POST | `/v1/mindgames/tournaments` · `…/{id}/registrations` | Tournaments | L, T, ST |
| GET | `/v1/mindgames/quests/{game}/worlds` | Quest worlds (qcode / qmaths / qlang) | L |
| GET | `/v1/mindgames/quests/levels/{id}` | Level config | L |
| POST | `/v1/mindgames/quests/levels/{id}/solutions` | Submit program / answers; server replays and awards stars | L |
| GET | `/v1/mindgames/qlang/decks?language=yo` | Word / phrase decks | L |
| POST | `/v1/mindgames/qlang/pronunciation` | Pronunciation check (self-hosted speech model, consent-gated) | L |

### 8.10 EdNet (educators)

Adult educators only. Roles: **E** educator (individual or school member) · **AP** appraiser / school leader · **S** school admin · **TU** listed tutor · **G** guardian (marketplace bookings).

**Profile and Ed-Connect**

| Method | Path | Purpose | Roles |
|---|---|---|---|
| GET / PUT | `/v1/ednet/me/profile` | Educator profile, subjects, levels, visibility | E |
| POST | `/v1/ednet/me/verifications` | Start ID / teaching-registration / background verification | E |
| GET | `/v1/ednet/educators?subject=&region=&credential=` | Search verified educators (network) | E, S |
| GET / POST | `/v1/ednet/communities` · `…/{id}/posts` | Communities of practice and posts (moderated) | E |
| POST | `/v1/ednet/mentorships` · `PATCH …/{id}` | Request / accept / end mentoring | E |
| GET / POST | `/v1/ednet/events` · `…/{id}/registrations` | Webinars and events | E |
| GET / POST | `/v1/ednet/jobs` · `…/{id}/applications` | School job board and applications | S (post), E (apply) |

**Appraisal**

| Method | Path | Purpose | Roles |
|---|---|---|---|
| GET / POST | `/v1/ednet/orgs/{orgId}/appraisal-frameworks` | Framework templates and school frameworks | AP, S |
| GET / POST | `/v1/ednet/orgs/{orgId}/appraisal-cycles` | Create and open cycles | AP, S |
| GET | `/v1/ednet/appraisals?cycleId=&educatorId=` | Appraisals visible to the caller | E (own), AP |
| PATCH | `/v1/ednet/appraisals/{id}` | Self-review, manager ratings, comments (`If-Match`) | E, AP |
| POST | `/v1/ednet/appraisals/{id}/observations` | Record lesson observation (offline-sync capable) | AP |
| POST | `/v1/ednet/appraisals/{id}/evidence` | Attach evidence | E, AP |
| POST | `/v1/ednet/appraisals/{id}/evidence-summary` | Self-hosted AI summary of submitted evidence (no scoring) | AP |
| POST | `/v1/ednet/appraisals/{id}/sign-off` | Sign off (appraiser, then educator acknowledgement) | AP, E |
| POST | `/v1/ednet/appraisals/{id}/appeals` | Appeal a signed-off appraisal | E |
| GET / POST | `/v1/ednet/me/development-goals` | Development plan goals linked to courses | E, AP |

**Short courses and certification**

| Method | Path | Purpose | Roles |
|---|---|---|---|
| GET | `/v1/ednet/courses?category=&format=` | CPD course catalogue | P, E |
| POST | `/v1/ednet/courses/{id}/enrollments` | Enrol (self, or assigned by school) | E, S |
| GET | `/v1/ednet/courses/{id}/units/{unitId}` | Course unit content | E |
| POST | `/v1/ednet/courses/{id}/practicum-submissions` | Submit practicum task (lesson plan, micro-lesson video) | E |
| GET / POST | `/v1/ednet/me/cpd-log` | CPD transcript; add external CPD with evidence | E |
| POST | `/v1/ednet/certifications/{code}/exam-sessions` | Start certification exam (CBT engine, proctoring rules) | E |
| GET | `/v1/ednet/me/credentials` | My credentials (Open Badges / VC) | E |
| GET | `/v1/public/credentials/{verificationCode}` | Public credential verification (status, issuer, expiry) | P |
| POST | `/admin/v1/ednet/credentials/{id}/revoke` | Revoke credential with reason | ST |

**Resources**

| Method | Path | Purpose | Roles |
|---|---|---|---|
| GET | `/v1/ednet/resources?framework=&class=&subject=&term=&week=&kind=` | Browse and search the library | E |
| GET | `/v1/ednet/resources/{id}` | Resource detail and download | E |
| POST | `/v1/ednet/resources` | Contribute a resource (goes to review) | E |
| POST | `/v1/ednet/resources/{id}/ratings` | Rate and review | E |
| POST | `/v1/ednet/resources/{id}/assign` | Assign to a class (creates Classroom assignment) | E (teacher of class) |
| GET / POST | `/v1/ednet/me/collections` | Personal and shared collections | E |

**Growth and productivity workspace**

| Method | Path | Purpose | Roles |
|---|---|---|---|
| GET / POST | `/v1/ednet/me/lesson-plans` · `PATCH …/{id}` | Lesson plans | E |
| POST | `/v1/ednet/ai/lesson-plan-drafts` | Self-hosted AI lesson plan / scheme-of-work draft (SSE stream) | E |
| POST | `/v1/ednet/ai/worksheet-drafts` | Worksheet / quiz draft from the item bank | E |
| POST | `/v1/ednet/classes/{classId}/report-comments/drafts` | Draft report-card comments for a class (async batch) | E (teacher of class) |
| PATCH | `/v1/ednet/report-comments/{id}` | Edit and approve a comment | E |
| POST | `/v1/ednet/marking-assist` | Rubric-based marking suggestions; teacher confirms | E |
| GET / PUT | `/v1/ednet/me/planner` | Planner, timetable, deadlines | E |
| GET | `/v1/ednet/me/growth` | Growth dashboard: CPD hours, credentials, goals, class trends, time saved | E |

**Ed-Connect tutor marketplace (phase 4)**

| Method | Path | Purpose | Roles |
|---|---|---|---|
| PUT | `/v1/ednet/me/tutor-listing` | Create / update listing (needs valid safeguarding credential + background check) | E |
| GET | `/v1/ednet/tutors?subject=&level=&language=` | Find tutors | G |
| POST | `/v1/ednet/bookings` | Book a session (Idempotency-Key; recording consent required for minors) | G |
| PATCH | `/v1/ednet/bookings/{id}` | Confirm, reschedule, cancel | G, TU |
| POST | `/v1/ednet/bookings/{id}/ticket` | Join video session | G, L, TU |
| POST | `/v1/ednet/bookings/{id}/reviews` | Review after session | G |
| GET | `/v1/ednet/me/payouts` | Tutor payouts | TU |

### 8.11 Classroom (educators and schools)

| Method | Path | Purpose | Roles |
|---|---|---|---|
| GET / POST | `/v1/classes` | List / create classes | T, S |
| POST | `/v1/classes/{id}/join-codes` | Generate join code | T |
| POST | `/v1/classes/{id}/roster-imports` | CSV / Google Classroom import (async) | T, S |
| GET / POST | `/v1/classes/{id}/assignments` | Cross-module assignments | T |
| GET | `/v1/assignments/{id}/results` | Results per learner | T |
| GET | `/v1/classes/{id}/analytics` | Cohort analytics | T, S |
| GET | `/v1/orgs/{orgId}/seats` | Seat usage | S |

### 8.12 Parent experience and notifications

| Method | Path | Purpose | Roles |
|---|---|---|---|
| GET | `/v1/guardians/me/children` | All children with a summary card each | G |
| GET | `/v1/learners/{id}/reports/weekly?week=2026-W47` | Weekly report | G |
| GET / PUT | `/v1/me/notification-preferences` | Channels (WhatsApp, SMS, email, push), quiet hours | G, T |
| GET | `/v1/notifications` · `PATCH …/{id}` | In-app inbox, mark read | any |

### 8.13 Safety

| Method | Path | Purpose | Roles |
|---|---|---|---|
| POST | `/v1/safety/reports` | Report a user, message, project or game | any |
| POST | `/v1/safety/blocks` | Block a user | L, G |
| GET | `/admin/v1/safety/cases` · `PATCH …/{id}` | Safeguarding case management | ST (DSL role) |

### 8.14 Admin API (staff only, summary)

`/admin/v1/content/*` (publish workflow) · `/admin/v1/catalog/*` (products, prices) · `/admin/v1/olympiad/*` (contest setup, integrity review) · `/admin/v1/mindgames/tournaments/*` · `/admin/v1/billing/refunds` · `/admin/v1/support/*` (impersonation is **read-only** and audited) · `/admin/v1/ai/*` (model deployments, prompt versions, eval results, safety review queue).

### 8.15 Partner API (phase 3, summary)

| Path | Purpose | Scope |
|---|---|---|
| `GET/POST /partner/v1/oneroster/*` | OneRoster 1.2 rosters (orgs, classes, users, enrollments) | `roster:read`, `roster:write` |
| `GET /partner/v1/results` | Assignment and mock results for the partner's classes | `results:read` |
| `POST /partner/v1/lti/launch` | LTI 1.3 launch into IQSkool activities | LTI |
| `POST /partner/v1/webhook-endpoints` | Register outbound webhook endpoints | `webhooks:manage` |

---

### 8.16 Resource Hub (step 2.7; public catalogue pages live since 0.6)

| Method | Path | Purpose | Roles |
|---|---|---|---|
| GET | `/v1/resource-hub/items?category=&source=&level=&age=` (source: own or affiliate) | Catalogue (affiliate URLs never included) | P, L, G, T |
| GET | `/v1/resource-hub/item?slug=` | Item detail; `affiliateLink` only for signed-in adults | P, G, T, S |
| GET | `/v1/resource-hub/library?learnerId=` | A learner's or adult's library | L (own), G (children), T |
| POST | `/v1/resource-hub/library` | Grant an item: guardian approval, school licence (Idempotency-Key) | G, S |
| PUT | `/v1/resource-hub/reading-progress` | Save reader position and minutes (offline-sync capable) | L |
| GET | `/v1/resource-hub/affiliate-click?item=` | Record an adult's click (token, hashed IP) and redirect to the partner; 403 for learners and visitors | G, T, S |
| GET | `/v1/resource-hub/licence-keys?libraryItemId=` | Reveal a software licence key to the owner | G, T, S |
| POST | `/webhooks/affiliate-postback` | Partner conversion postback (signature per partner) → `rs_affiliate_conversions` | Partner |
| POST | `/admin/api/v1/resource-hub/*` | Catalogue, safety/privacy review, partners, conversion import | ST |

Rules: affiliate links never appear in responses to learner tokens or sessions; every affiliate response includes `disclosure` text; purchases of own items use `/v1/billing/checkout-sessions` with a `resource` product.

## 9. Realtime API

### 9.1 Connection

1. Client calls `POST /v1/mindgames/games/{id}/ticket` (or `/olympiad/contests/{id}/enter`) → `{ ticket, url }`.
2. Client opens `wss://rt.iqskool.com/ws?ticket=…` within 60 s.
3. Server validates the ticket, joins the room, sends the full state snapshot.
4. On disconnect the client reconnects with `resume` + last `seq`; the server replays missed messages (or sends a fresh snapshot).

### 9.2 Message envelope

```json
{ "t": "move", "room": "game_01JCZ...", "seq": 42, "ts": 1795430400123, "d": { ... } }
```

| Direction | Type `t` | Payload `d` | Used by |
|---|---|---|---|
| C→S | `join` / `resume` | `{ lastSeq }` | all |
| S→C | `state` | Full snapshot (board, clocks, players; **no hidden info**) | all |
| C→S | `move` | Chess: `{ uci: "e2e4" }` · Words: `{ tiles: [...], dir: "H" }` · Q-Maths: `{ answer }` | games |
| S→C | `moved` | Validated move + new clocks / scores | games |
| S→C | `rejected` | `{ reason: "illegal_move" \| "not_your_turn" \| "time_up" }` | games |
| C→S | `offer` | `{ kind: "draw" \| "rematch" \| "takeback" }` | chess |
| C→S | `resign` | — | games |
| C→S | `emote` | `{ id: "good_game" }` (preset list only for under-13s) | games |
| S→C | `clock` | `{ white: ms, black: ms }` (server-authoritative) | timed games |
| S→C | `rack` | Your tiles only (sent privately) | words |
| C→S | `submit` | Contest answer / code (also has REST fallback) | contests |
| S→C | `leaderboard` | Top N + your rank (frozen near the end) | contests |
| S→C | `end` | Result, rating changes, rewards | all |
| S↔C | `ping` / `pong` | latency measurement | all |

Rules: the server validates every move with the shared engine package; clients never decide results. Bands 1–2 receive no free-text chat channel at all.

### 9.3 Server-Sent Events

`GET /v1/stream?topics=notifications,class:{id}` delivers `event: notification`, `event: assignment.updated`, `event: report.ready`. AI tutor responses stream over SSE from `POST /v1/ai/tutor/messages` (see §10).

---

## 10. Internal self-hosted AI API

The AI platform runs **entirely inside IQSkool's own infrastructure** (see ARCHITECTURE.md §11). No learner data or prompt is ever sent to a third-party AI API. The AI gateway is reachable **only from inside the VPC** (mTLS); clients never call it directly. Instead they call feature endpoints on the App API, which apply authorisation, consent and quota checks first.

### 10.1 Public feature endpoints (App API → AI gateway)

| Method | Path | Feature | Roles |
|---|---|---|---|
| POST | `/v1/ai/tutor/conversations` | Start tutor conversation bound to a skill / item / lesson | L (consent `ai_tutor`) |
| POST | `/v1/ai/tutor/conversations/{id}/messages` | Send message; response streams via SSE | L |
| POST | `/v1/studymate/items/{id}/hints` | Hint ladder (pre-authored → AI) | L |
| POST | `/v1/techkids/code-feedback` | Code feedback | L (10+) |
| POST | `/v1/examprep/essays/{id}/feedback` | Essay / writing feedback | L (12+) |
| POST | `/v1/mindgames/qlang/pronunciation` | Pronunciation scoring (speech model) | L (consent `voice_practice`) |
| POST | `/v1/studymate/homework-scans` | Photo → recognised problem → guided steps | L (13+, or guardian-enabled) |

AI endpoints return `503 ai.capacity_unavailable` when the GPU pool is saturated. Clients then fall back to pre-authored hints and solutions.

### 10.2 Internal AI gateway endpoints

| Method | Path | Purpose |
|---|---|---|
| POST | `/internal/ai/v1/generate` | Text generation: `{ feature, promptTemplate, version, variables, band, language, stream }` |
| POST | `/internal/ai/v1/embed` | Embeddings for RAG indexing (batch) |
| POST | `/internal/ai/v1/retrieve` | RAG search with filters (`band`, `subject`, `framework`, `language`) |
| POST | `/internal/ai/v1/moderate` | Safety classification of text (input or output) |
| POST | `/internal/ai/v1/transcribe` | Speech-to-text |
| POST | `/internal/ai/v1/synthesize` | Text-to-speech |
| POST | `/internal/ai/v1/ocr` | Image → text / math |
| GET | `/internal/ai/v1/deployments` | Active model deployments and health |

Example internal request:

```json
POST /internal/ai/v1/generate
{
  "feature": "tutor",
  "promptTemplate": "tutor.socratic",
  "templateVersion": "2026-11-01",
  "band": "teen",
  "language": "en-NG",
  "learnerPseudoId": "5c1f…",
  "context": { "skillCode": "MATH.ALG.LINEAR_EQ.ONE_VAR", "itemId": "itm_01J…" },
  "messages": [{ "role": "learner", "content": "I don't get how to move the 3 to the other side" }],
  "stream": true
}
```

The gateway: checks the quota → runs the input safety model → retrieves curriculum chunks → renders the versioned prompt → routes to the right self-hosted model deployment → runs the output safety and answer-leak checks → streams the reply → records `ai.ai_usage`.

---

## 11. Webhooks

### 11.1 Inbound (payment and messaging providers)

| Endpoint | Verification | Handling |
|---|---|---|
| `POST /webhooks/paystack` | `x-paystack-signature` HMAC-SHA512 of the raw body | Store raw in `billing.provider_events` (unique on provider event ID) → `200` fast → process in a worker |
| `POST /webhooks/flutterwave` | `verif-hash` header against the configured secret | Same |
| `POST /webhooks/stripe` | `Stripe-Signature` (timestamped HMAC, tolerance 5 min) | Same |
| `POST /webhooks/whatsapp` | Meta `X-Hub-Signature-256` | Delivery receipts, opt-outs |
| `POST /webhooks/termii` | Shared secret + IP allowlist | SMS delivery receipts |

Processing is idempotent. A payment is only trusted after a **server-to-server verification call** to the provider, not from the webhook body alone.

### 11.2 Outbound (to schools and partners)

- Events: `assignment.completed`, `mock.completed`, `contest.result.published`, `roster.sync.completed`, `subscription.updated`, `ednet.appraisal.signed_off`, `ednet.credential.issued`, `ednet.course.completed` (school-assigned CPD).
- Headers: `IQS-Event-Id`, `IQS-Event-Type`, `IQS-Timestamp`, `IQS-Signature: v1=<hex HMAC-SHA256(secret, timestamp + "." + body)>`.
- Delivery: at-least-once, exponential backoff for 72 h, auto-disable after repeated failures, replay from the partner dashboard.
- Payloads contain **pseudonymous learner IDs** unless the partner is the learner's school with consent to receive names.

---

## 12. Event contracts

Internal domain events are rows in `sys_outbox` (event type `<module>.<event>`), with versioned JSON payloads documented in `docs/events/` and validated by PHPUnit tests:

```json
{
  "id": "evt_01JCZ…",
  "type": "studymate.skill.mastered",
  "version": 1,
  "occurredAt": "2026-11-17T09:30:00Z",
  "orgId": "org_01J…",
  "learnerId": "lrn_01J…",
  "data": { "skillCode": "MATH.ALG.LINEAR_EQ.ONE_VAR", "pMastery": 0.96, "source": "practice" },
  "trace": { "traceparent": "00-…" }
}
```

Rules: add-only changes within a version; a breaking change publishes `version: 2` in parallel until all consumers migrate; every consumer dedupes by `id` (`platform.inbox_dedup`).

---

## 13. API lifecycle, versioning and SDKs

| Practice | How |
|---|---|
| **Contract-first** | Hand-written `docs/openapi.yaml` (OpenAPI 3.1), linted in CI and published to the developer portal (`/developers`); every endpoint's `api_validate()` rules match it |
| **Breaking-change gate** | CI diffs the OpenAPI spec against `main` (oasdiff); breaking changes fail unless the version is bumped |
| **Clients** | A small `public/assets/js/api.js` fetch helper for in-page JS; partner SDK snippets (PHP, JavaScript, Python) generated from the Partner API spec |
| **Contract tests** | PHPUnit feature tests call every endpoint and validate responses against `openapi.yaml`; payload tests for every event |
| **Docs** | Developer portal (Scalar / Redoc) with examples, error catalogue, changelog |
| **Mobile compatibility** | Old app versions stay supported for 6 months; `X-App-Version` header; server can return `426 Upgrade Required` with a store link |
| **Deprecation** | `Deprecation` + `Sunset` headers, changelog, emails to partners; 12-month window for major versions |

---

## 14. Worked examples

### 14.1 Guardian adds a child and buys Pro (Nigeria)

```http
POST /v1/orgs/org_01J…/learners
Authorization: Bearer <guardian token>
Content-Type: application/json

{ "displayName": "Tobi", "birthYear": 2016, "birthMonth": 4,
  "curriculum": { "framework": "NG-NERDC", "classLevel": "PRIMARY5", "subjects": ["MATH","ENG"] } }
```

```http
201 Created
{ "data": { "id": "lrn_01JD…", "band": "junior", "consentRequired": ["account"] } }
```

```http
POST /v1/billing/checkout-sessions
Idempotency-Key: 6f1d2b0e-…

{ "priceId": "pri_pro_NG_month_6", "learnerIds": ["lrn_01JD…"], "method": "bank_transfer" }
```

```http
201 Created
{ "data": { "id": "chk_01JD…", "provider": "paystack",
  "redirectUrl": "https://checkout.paystack.com/…",
  "amount": { "amountMinor": 2430000, "currency": "NGN", "formatted": "₦24,300" },
  "expiresAt": "2026-11-17T10:30:00Z" } }
```

₦4,500 × 6 months − 10% = ₦24,300. When Paystack confirms, the webhook → verification → `subscription.activated` → entitlements are written → the cache is invalidated.

### 14.2 Learner answers a StudyMate item

```http
POST /v1/studymate/practice-sessions/ps_01J…/answers
Authorization: Bearer <learner token>
Idempotency-Key: 0c5e…

{ "itemId": "itm_01J…", "itemVersion": 3, "response": { "choice": "B" },
  "durationMs": 21400, "hintsUsed": 1, "clientTs": "2026-11-17T09:29:58Z" }
```

```http
200 OK
{ "data": {
    "correct": true,
    "feedback": "Great! You moved +3 across as −3.",
    "mastery": { "skillCode": "MATH.ALG.LINEAR_EQ.ONE_VAR", "before": 0.71, "after": 0.83 },
    "rewards": { "xp": 10, "streakDays": 6 },
    "next": { "itemId": "itm_01K…" } } }
```

### 14.3 Feature locked by plan

```http
POST /v1/techkids/courses/crs_data_science/enrollments
```

```http
402 Payment Required
Content-Type: application/problem+json

{ "code": "billing.entitlement_required", "status": 402,
  "title": "This course is in the Genius tier",
  "upgradeOptions": [{ "product": "plan.genius", "priceId": "pri_genius_NG_month_1" }] }
```

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| AP-01 | Web forms post to handlers with CSRF; JSON writes send the CSRF header | ✅ | 0.3 | `includes/security_functions.php` |
| AP-02 | Public status endpoint | ✅ | 0.6 | `public/status.php` · `includes/site_functions.php` |
| AP-03 | Paystack webhook | ✅ | 0.9 | `public/webhooks/paystack.php` |
| AP-04 | OpenAPI contract — built: first draft; left: every v1 endpoint, examples and error codes | ◐ | 2.6 | `docs/openapi.yaml` |
| AP-05 | API helpers — built: bearer token auth with scopes, rate limit, problem+json errors; left: rate-limit headers, idempotency keys | ◐ | 2.6 | `includes/api_functions.php` |
| AP-06 | v1 endpoints for the app — built: `GET /api/v1/notifications`; left: auth, learner, parent, practice sync | ◐ | 2.6 | `public/api/v1/` |
| AP-07 | Staff admin API | ☐ | 0.10 | `public/admin/api/` |
| AP-08 | Contract tests in CI: Redocly lint and oasdiff | ☐ | 2.6 | `tests/Feature/Api/` |
| AP-09 | Partner OAuth client credentials, scopes and signed webhooks — built: signed outbound webhooks (SSRF-safe, retried); left: partner OAuth client credentials | ◐ | 3.5 | `includes/partner_functions.php` · `scripts/webhooks-deliver.php` |
| AP-10 | OneRoster 1.2 and LTI 1.3 — built: OneRoster 1.1 CSV export; left: OneRoster 1.2 API, LTI 1.3 | ◐ | 3.5 | `includes/partner_functions.php` |
| AP-11 | Termii and WhatsApp delivery webhooks | ✅ | 1.4 | `public/webhooks/termii.php` · `public/webhooks/whatsapp.php` |
