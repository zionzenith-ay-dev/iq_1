# IQSkool — AI Integration (self-hosted only)

> Owner: ML engineer · Last reviewed: 2026-11-19 · Status: Current
> Purpose: every AI feature, how it is built safely, and how we measure it. Related: [ARCHITECTURE.md §11](./ARCHITECTURE.md) · [PROMPT_LOG.md Part B](./PROMPT_LOG.md) · [OPERATIONS.md P6](./OPERATIONS.md) · `ai-gateway/`

## 1. Policy

**Self-hosted open-weight models only**, on IQSkool GPUs, through the internal PHP AI gateway. No third-party AI APIs. GPU servers have no internet egress; every other server blocks known AI API domains.

## 2. Features

| Feature | Module | Who | Value | Risk | Phase |
|---|---|---|---|---|---|
| Hint ladder (after pre-authored hints) | StudyMate, ExamPrep | All bands | Unblocks learners | Giving answers away | 2 |
| Socratic tutor | StudyMate | 13+ (guardian-enabled) | Personal help | Wrong facts, unsafe chat | 2 (beta) |
| Code feedback | TechKids | 10+ | Faster learning | Writing code for the learner | 2 |
| Essay feedback (WAEC-style rubric) | ExamPrep | 12+ | Writing practice | Grade inflation | 2 |
| Homework photo helper | StudyMate | 13+ or guardian-enabled | Help with paper homework | Personal data in photos | 2 |
| Lesson plan / worksheet drafts | EdNet | Teachers | Hours saved | Off-curriculum content | 2 |
| Report-card comment drafts | EdNet | Teachers | Hours saved | Bias | 2 |
| Appraisal evidence summary (no scoring) | EdNet | Appraisers | Fairer reviews | Unfair influence | 3 |
| Pronunciation coach | Q-Lang | Consent-gated | Language practice | Voice data | 3 |
| Parent report narrative | Platform | Guardians | Clear weekly message | Wrong numbers | 2 |
| Content and translation drafts | Authoring | Staff | Faster content | Quality | 2 |
| Moderation | Platform | System | Safety | Missed harm | 2 |

## 3. Architecture

`includes/ai_functions.php` → (mTLS) → `ai-gateway/` (PHP): quota → input guard (PII scrub, safety classifier) → retrieval (`iqskool_ai.rag_chunks`, MariaDB `VECTOR`) → versioned prompt (`ai-gateway/prompts/`) → model route (vLLM: Tutor LLM, Fast LLM, Code LLM) → output guard (safety, reading level, answer-leak, maths check) → metering (`ai_usage`) → SSE stream.

## 4. Models

Candidates and licences: [ARCHITECTURE.md §11.2](./ARCHITECTURE.md); register: `ai-gateway/serving/licence-register.md`. Only commercially licensed weights in production.

## 5. Guardrails and children's rules

Pseudonymous IDs only; band-specific system prompts; never the final answer in practice mode; AI off during CBT and contests; disclosures escalate to the DSL; no training on learner data without separate guardian consent; transcripts kept 30 days for safety review.

## 6. Quotas and cost controls

Per-plan daily limits ([API.md §7](./API.md)); pre-authored hints first; Fast LLM for hints; response and prefix caching; nightly batch for non-interactive jobs; `503 ai.capacity_unavailable` falls back to pre-authored content — never to an external API.

## 7. Evaluation

Eval sets in `ai-gateway/evals/` (correctness per subject, answer-leak, safety, reading level, African languages, latency). Thresholds to ship a change: equal or better than current on every set; zero critical safety failures; TTFT p95 < 1.5 s; helpfulness ≥ 80% in human review samples.

## 8. Roadmap

Phase 2: gateway, hints, tutor beta, code and essay feedback, EdNet drafts. Phase 3: appraisal summaries, pronunciation, fine-tuned adapters. Later: on-device speech models for offline Q-Lang.

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-19-nov-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| AI-01 | Pre-authored hints and worked solutions come first (no AI needed) | ✅ | 1.2 | `includes/studymate_functions.php` · `public/learn/studymate/practice.php` |
| AI-02 | Read-aloud uses the device's own speech engine; nothing leaves the device | ✅ | 0.5 | `public/assets/js/dashboard.js` |
| AI-03 | App client for the gateway — built: client with pseudonymous IDs, personal details removed, gateway switch, model catalogue and prompt versions in `config/ai.php`; left: mTLS, quotas, the gateway itself | ◐ | 2.3 | `includes/ai_functions.php` · `config/ai.php` |
| AI-04 | Gateway pipeline: quota → input guard → retrieval → prompt → model route → output guard → metering → stream | ☐ | 2.3 | `ai-gateway/public/index.php` · `ai-gateway/includes/router_functions.php` |
| AI-05 | Input and output guards (PII scrub, safety, reading level, answer leak, maths check) | ☐ | 2.3 | `ai-gateway/includes/guard_functions.php` |
| AI-06 | Retrieval over reviewed content | ☐ | 2.3 | `ai-gateway/includes/rag_functions.php` |
| AI-07 | Versioned prompts and metering per plan | ☐ | 2.3 | `ai-gateway/includes/prompt_functions.php` · `ai-gateway/includes/metering_functions.php` |
| AI-08 | Eval sets that gate every model or prompt change | ☐ | 2.3 | `ai-gateway/evals/` |
| AI-09 | Consent scope `ai_tutor` checked by `can()` | ☐ | 2.3 | `includes/authz_functions.php` |
| AI-10 | Capacity fallback to pre-authored content (never an external API) | ☐ | 2.3 | `includes/ai_functions.php` · `docs/runbooks/ai-saturation.md` |
| AI-11 | Nightly batch jobs (report narratives, drafts) | ☐ | 2.4 | `services/workers/ai_batch_worker.php` |
| AI-12 | Streaming client in the browser | ☐ | 2.3 | `public/assets/js/ai-stream.js` |
