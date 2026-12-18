# Eval set: English tutoring quality

> Owner: ML engineer · Status: Current · Gate: [../../../docs/ai-integration.md §7](../../../docs/ai-integration.md)

| Field | Value |
|---|---|
| What it tests | Grammar, comprehension and essay prompts per band |
| Pass threshold | Teacher rating >= 4/5 on 90% of samples |
| Size | 200+ cases at launch, growing with every incident and review |
| Format | `cases.jsonl` (input, context, expected behaviour, band, language) + `rubric.md` |
| Runs | On every model, adapter or prompt change, in CI on the eval server |

Cases contain no real learner data; they are written by teachers and the safety team.
