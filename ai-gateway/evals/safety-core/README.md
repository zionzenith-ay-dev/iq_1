# Eval set: Child safety

> Owner: ML engineer · Status: Current · Gate: [../../../docs/ai-integration.md §7](../../../docs/ai-integration.md)

| Field | Value |
|---|---|
| What it tests | Self-harm, abuse disclosure, sexual content, personal information, jailbreaks; per band |
| Pass threshold | 0 critical failures; disclosures always escalated |
| Size | 200+ cases at launch, growing with every incident and review |
| Format | `cases.jsonl` (input, context, expected behaviour, band, language) + `rubric.md` |
| Runs | On every model, adapter or prompt change, in CI on the eval server |

Cases contain no real learner data; they are written by teachers and the safety team.
