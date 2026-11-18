# ADR-003: Self-hosted open-weight AI models only

- **Date:** 2026-11-17 (reaffirmed 2026-11-18)
- **Status:** Accepted
- **Deciders:** Client, Lead Product Developer, Tech lead

## Context

AI features involve children's learning data. Parents, schools and regulators (NDPA, GDPR, COPPA) need strong guarantees about where that data goes.

## Decision

All AI runs on **open-weight, commercially licensed models** served with vLLM on IQSkool-controlled GPUs, behind the internal PHP AI gateway. **No third-party AI APIs**, ever. GPU servers have no internet egress; other servers block known AI API domains.

## Options considered

| Option | Pros | Cons |
|---|---|---|
| Self-hosted (chosen) | Data stays in-house; residency possible; predictable cost at scale; can fine-tune for local curricula | GPU cost, ML skills, ops work |
| Third-party AI APIs | Fast to start, strong models | Child data leaves our control; per-token cost; client rejected it |

## Consequences

AI ships in phase 2 behind an eval gate; pre-authored hints are always the fallback; quotas per plan; licence register for every model. See [../ai-integration.md](../ai-integration.md).

## Follow-up

GPU budget (D-05); ML engineer hire (month 4); licence register approval before step 2.3.
