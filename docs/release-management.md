# IQSkool — Release Management

> Owner: Tech lead · Last reviewed: 2026-11-18 · Status: Current
> Purpose: environments, versioning, release train, freezes and rollback. Related: [cicd-guide.md](./cicd-guide.md) · [qa-guide.md §8](./qa-guide.md) · [changelog.md](./changelog.md)

## 1. Versioning and cadence

Semantic versioning. **Weekly release train** (Tuesdays 10:00 WAT) plus hotfixes. Android TWA wrapper released only when the shell changes.

## 2. Release flow

Feature branches → `main` (always releasable) → staging (auto) → regression pack → release notes → approval (tech lead + product) → production (one server, then all) → monitor 30 min → announce.

## 3. Feature switches

Unfinished work ships behind switches (`sys_feature_switches`) with dependencies and early access for pilot schools. Switches are removed within two releases of full rollout.

## 4. Database changes

Expand → migrate data → contract (one release later). Never edit an applied migration (CI blocks it).

## 5. Freeze windows

| Window | Frozen |
|---|---|
| JAMB UTME window and 2 weeks before | ExamPrep, CBT, identity |
| WAEC / NECO exam periods | ExamPrep |
| Olympiad contest days | Olympiad, realtime, identity |
| First 2 weeks of each school term | Onboarding, rosters, billing |
| 48 h before promotions | Billing, checkout |

## 6. Rollback

Switch `current` to the previous release (seconds); feature switch off for a single feature; rollback rehearsed on staging every quarter.

## 7. Communication

Changelog entry ([changelog.md](./changelog.md)), in-app "What's new" for users affected, email to schools for changes that affect them, status page for incidents.
