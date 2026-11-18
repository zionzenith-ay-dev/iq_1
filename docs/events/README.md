# IQSkool — Domain Events

> Owner: Tech lead · Last reviewed: 2026-11-18 · Status: Current
> Purpose: the contract for every event written to `sys_outbox`. Related: [ARCHITECTURE.md §7.4](../ARCHITECTURE.md) · [API.md §12](../API.md)

## Envelope

```json
{ "id": "evt_01J…", "type": "studymate.skill.mastered", "version": 1, "occurredAt": "2026-11-18T09:30:00Z",
  "orgId": "org_01J…", "learnerId": "lrn_01J…", "data": { }, "requestId": "req_…" }
```

## Rules

- Written with `emit_event()` in the same transaction as the change.
- The outbox relay calls listeners at least once; listeners dedupe with `sys_inbox_dedup`.
- Add-only changes within a version; breaking changes publish `version: 2` alongside v1 until all listeners move.
- One file per event in this folder (`<type>.md`) with the `data` fields, producer and listeners, added when the event is built.

## Catalogue

| Event | Producer | Listeners | Step |
|---|---|---|---|
| `learner.created` | profiles | gamification, progress, notifications | 0.7 |
| `consent.granted` / `consent.revoked` | consent | all modules (feature gating), notifications | 0.7 |
| `subscription.activated` / `.lapsed` / `.changed` | billing | entitlement cache, notifications | 0.9 |
| `payment.succeeded` / `.failed` / `.refunded` | billing | ledger, notifications | 0.9 |
| `skill.attempted` / `skill.mastered` | studymate, examprep, mindgames | progress, gamification, recommendations | 1.2 |
| `lab.run.completed` / `project.submitted` | techkids | classroom, gamification, review queue | 1.3 |
| `assignment.created` / `.completed` | classroom | notifications, webhooks | 1.7 |
| `mock.completed` | examprep | progress, parent report, webhooks | 2.1 |
| `game.finished` | realtime | mindgames ratings, gamification, anti-cheat | 2.2 |
| `ednet.resource.assigned` | ednet | classroom, modules | 2.4 |
| `ednet.course.completed` / `ednet.credential.issued` / `.revoked` | ednet | credentials, appraisal, notifications, webhooks | 2.4 |
| `contest.result.published` | olympiad | gamification, certificates, webhooks | 3.1 |
| `ednet.appraisal.signed_off` | ednet | cpd recommendations, webhooks | 3.4 |
| `safety.flag.raised` | any | safeguarding | 0.10 |
| `learner.erasure_requested` | privacy | every module (delete/anonymise) | 0.8 |
