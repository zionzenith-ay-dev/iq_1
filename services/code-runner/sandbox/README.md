# Code-runner sandbox

> Owner: Tech lead · Status: Current · Step 3.2 · Related: [../../../docs/security.md](../../../docs/security.md)

Runs untrusted learner code for TechKids (Elite/Genius) and Olympiad informatics.

| Control | Setting |
|---|---|
| Isolation | `isolate` sandbox inside gVisor containers on dedicated servers in a separate subnet |
| Network | None |
| Limits | CPU 2 s (exercise) / per-problem for contests; memory 256 MB; output 64 KB; processes 16; wall time 10 s |
| Filesystem | Read-only base image; per-run temp directory deleted after the run |
| Languages | Python 3.12, Node 22, Java 21, C++ (g++), SQL (SQLite) |
| Queue | Redis queue; per-plan concurrency quotas |
| Results | Verdict, tests passed, stdout/stderr (truncated) → `tk_lab_runs` / `ol_submissions` |

Tests required: fork bombs, infinite loops, memory exhaustion, network attempts, file escape attempts — all must fail safely.
