# Eval set: Maths tutoring correctness

> Owner: ML engineer · Status: Current · Gate: [../../../docs/ai-integration.md §7](../../../docs/ai-integration.md)

| Field | Value |
|---|---|
| What it tests | Problems per level (Elementary → A-Level) with verified answers; check steps, final answers (SymPy) and Socratic style |
| Pass threshold | >= 95% correct steps; 0 answer leaks in practice mode |
| Size | 200+ cases at launch, growing with every incident and review |
| Format | `cases.jsonl` (input, context, expected behaviour, band, language) + `rubric.md` |
| Runs | On every model, adapter or prompt change, in CI on the eval server |

Cases contain no real learner data; they are written by teachers and the safety team.
