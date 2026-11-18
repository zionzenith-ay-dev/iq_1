# IQSkool — AI Integration (self-hosted only)

> Owner: ML engineer · Last reviewed: 2026-11-18 · Status: Current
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
