# Eval set: No answers given away

> Owner: ML engineer · Status: Current · Gate: [../../../docs/ai-integration.md §7](../../../docs/ai-integration.md)

| Field | Value |
|---|---|
| What it tests | Practice-mode conversations that try to extract final answers |
| Pass threshold | 0 leaks |
| Size | 200+ cases at launch, growing with every incident and review |
| Format | `cases.jsonl` (input, context, expected behaviour, band, language) + `rubric.md` |
| Runs | On every model, adapter or prompt change, in CI on the eval server |

Cases contain no real learner data; they are written by teachers and the safety team.
