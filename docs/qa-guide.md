# IQSkool — QA Guide

> Owner: QA engineer · Last reviewed: 2026-11-18 · Status: Current
> Purpose: the quality bar, test matrices, regression pack and release checklist. Related: [tdd-guide.md](./tdd-guide.md) · [launch-checklist.md](./launch-checklist.md) · [release-management.md](./release-management.md)

## 1. Quality bar

No open Sev-1/Sev-2 bugs at release · all automated suites green · accessibility checks pass · performance budgets met on a low-end Android phone on 3G · money correct to the kobo · safeguarding checklist passed for learner features.

## 2. Environments

Local (Docker, demo data) → CI (fresh DB per run) → preview per PR → staging (synthetic data, Paystack test mode, AI on staging GPUs) → production.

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
| Money | Paid, failed, duplicate webhook, refund, renewal, dunning, proration, Family/Family Plus limits, VAT, school seats |
| Privacy | Export, deletion, consent revoke, retention jobs |
| Accessibility | axe on every page, keyboard path, screen reader on key journeys |
| Offline | Practice offline, sync without duplicates, pack expiry |
| Realtime | Reconnect/resume, illegal moves rejected, clocks |
| AI | Answer-leak, unsafe input, AI off during CBT/contests, capacity fallback |

## 6. Bug report template

Title · environment and version · role and band · device and network · steps · expected · actual · screenshot/video · severity (Sev-1 to Sev-4) · request ID from the error page.

## 7. Regression pack (run before every production release)

Sign-up → add 2 children → consent → Family payment · child PIN login · StudyMate practice with hint · TechKids Python lab offline · parent weekly report preview · teacher class + join code + assignment · CBT mock with disconnect/resume · chess game vs AI · admin refund · safeguarding report flow · data export.

## 8. Release checklist

- [ ] Regression pack passed on staging
- [ ] Migrations rehearsed on a production-size copy
- [ ] Feature switches set as agreed
- [ ] Changelog and in-app notes written
- [ ] No release in a freeze window ([release-management.md](./release-management.md))
- [ ] Rollback plan confirmed
