# IQSkool — QA Guide

> Owner: QA engineer · Last reviewed: 2026-11-19 · Status: Current
> Purpose: **what is checked before a release** — the quality bar, device and role matrices, special areas and the regression pack. How to write tests: tdd-guide.md; the release checklist: release-management.md §8. Related: [tdd-guide.md](./tdd-guide.md) · [launch-checklist.md](./launch-checklist.md) · [release-management.md](./release-management.md)

## 1. Quality bar

No open Sev-1/Sev-2 bugs at release · all automated suites green · accessibility checks pass · performance budgets met on a low-end Android phone on 3G · money correct to the kobo · safeguarding checklist passed for learner features.

## 2. Environments

Local → CI → preview → staging → production; what each holds is in [devops-guide.md §2](./devops-guide.md). QA uses staging with synthetic data, Paystack test mode and AI on staging GPUs.

## 3. Device and network matrix

| Device | Browser | Network |
|---|---|---|
| Android 9, 2 GB RAM (e.g. Tecno/itel class) | Chrome, TWA | 3G, offline |
| Android 13, mid-range | Chrome | 4G |
| iPhone (recent iOS) | Safari | 4G |
| Windows laptop (school lab) | Chrome, Edge | Shared Wi-Fi |
| Chromebook | Chrome | Wi-Fi |

## 4. Module × role matrix (✔ test allowed, ✖ test denied)

| Module | Junior | Learner | Guardian | Teacher | School admin | Staff |
|---|---|---|---|---|---|---|
| StudyMate | ✔ | ✔ | view child | view class | view school | ✔ |
| TechKids | ✔ (band) | ✔ | view child | review | view | ✔ |
| ExamPrep CBT | ✔ | ✔ | ✖ take | schedule | view | ✔ |
| MindGames | presets only | ✔ | settings | ✖ | ✖ | moderate |
| Olympiad | ✔ | ✔ | register | team | entries | run |
| EdNet | ✖ | ✖ | ✖ | ✔ | ✔ | ✔ |
| Billing | ✖ | ✖ | ✔ | Teacher Pro | school | finance |

## 5. Special test areas

| Area | Tests |
|---|---|
| Security | CSRF on every form, escaping, access per role, tenant leakage, rate limits, file uploads, sandbox escape (code runner) |
| Money | Paid, failed, duplicate webhook, refund, buying again extends the term, end-date expiry, renewal reminders, Family/Family Plus limits, VAT, school seats |
| Privacy | Export, deletion, consent revoke, retention jobs |
| Accessibility | axe on every page, keyboard path, screen reader on key journeys |
| Offline | Practice offline, sync without duplicates, pack expiry |
| Realtime | Reconnect/resume, illegal moves rejected, clocks |
| AI | Answer-leak, unsafe input, AI off during CBT/contests, capacity fallback |

## 6. Bug report template

Title · environment and version · role and band · device and network · steps · expected · actual · screenshot/video · severity (Sev-1 to Sev-4) · request ID from the error page.

## 7. Regression pack (run before every production release)

Automated now: `npm run e2e` (tests/E2E, desktop and phone) and `composer smoke:auth`. By hand on real phones (§3) before a release: sign-up → add 2 children → consent → Family payment · child PIN login · StudyMate practice with hint · TechKids Python lab offline · parent weekly report preview · teacher class + join code + assignment · CBT mock with disconnect/resume · chess game vs AI · admin refund · safeguarding report flow · data export.

## 8. Release checklist

Moved to [release-management.md §8](./release-management.md) so there is one checklist for every release. The regression pack above (§7) is its first item.

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| QA-01 | Access per role: visitors to sign-in, wrong role 403, unrelated 404 | ✅ | 0.8 | `tests/Feature/DashboardPagesTest.php` · `scripts/smoke-test.php` · `scripts/auth-smoke.php` |
| QA-02 | Money: paid, failed, repeated confirmation, bad signature, ledger balance, extend term | ✅ | 0.9 | `tests/Feature/BillingRulesTest.php` · `scripts/auth-smoke.php` |
| QA-03 | Accessibility on every key page | ✅ | 0.5 | `scripts/a11y-check.js` |
| QA-04 | Content validation for every live subject, course and EdNet course | ✅ | 1.1 | `tests/Unit/StudymateFunctionsTest.php` · `tests/Unit/TechkidsFunctionsTest.php` · `tests/Feature/CoursesAndCredentialsTest.php` |
| QA-05 | Money tests — built: refund (two-person rule), VAT, renewal reminders, failed-payment email, reconciliation, school seat invoices and seats; left: Family child limit | ◐ | 0.9 | `scripts/auth-smoke.php` · `tests/Unit/BillingFunctionsTest.php` |
| QA-06 | Privacy tests — export, deletion request and cancel, consent withdrawal, retention (notifications, study helper, newsletter) | ✅ | 0.8 | `scripts/auth-smoke.php` · `tests/Unit/ConsentFunctionsTest.php` · `tests/Unit/SiteFunctionsTest.php` · `tests/Unit/AiFunctionsTest.php` |
| QA-07 | Regression pack as browser journeys — built: 8 Playwright journeys (desktop and phone) in CI; left: more journeys as features land | ◐ | L.1 | `tests/E2E/` · `playwright.config.js` |
| QA-08 | Offline practice and sync without duplicates | ✅ | 1.6 | `public/assets/js/offline-sync.js` · `tests/E2E/offline-sync.spec.js` · `public/api/v1/sync/batches.php` |
| QA-09 | Realtime reconnect, illegal moves, clocks | ☐ | 2.2 | `services/realtime/server.php` |
| QA-10 | AI answer-leak, unsafe input, off during CBT, fallback | ☐ | 2.3 | `ai-gateway/evals/` |
| QA-11 | Device and network matrix on real phones | ☐ | L.2 | `docs/qa-guide.md` |
