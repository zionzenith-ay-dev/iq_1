# IQSkool — Safeguarding and Child Safety

> Owner: Designated Safeguarding Lead (DSL) + DPO · Last reviewed: 2026-11-19 · Status: Current
> Purpose: the rules for any feature a learner under 18 can see. Every PR touching learner features must pass the checklist in §10. Related: [privacy-engineering.md](./privacy-engineering.md) · [OPERATIONS.md P13](./OPERATIONS.md) · [ARCHITECTURE.md §12](./ARCHITECTURE.md)

## 0. Rule index (quote these IDs elsewhere)

These rules are canonical here; other documents (ARCHITECTURE, CLIENT_REQUIREMENTS, security, content-guide, resource-hub) quote the ID instead of rewording the rule (efficiency-and-qa.md D-09, 19 Nov 2026).

| ID | Rule | Detail |
|---|---|---|
| SG-01 | Under-13s never self-register; a guardian or school creates the account; no email; PIN or picture password on a trusted device | §2 · ADR-006 |
| SG-02 | Verifiable parental consent is recorded with policy version, method and time, per scope, and is revocable; learning features for minors need active consent (`can()`) | §2 |
| SG-03 | 13–17s may hold their own login with guardian approval | §2 |
| SG-04 | Data minimisation: first name or nickname, birth year and month only, no child photos by default, no precise location, pseudonymous IDs in analytics and AI | §3 |
| SG-05 | Social, AI and leaderboard features follow the age-band table | §4 |
| SG-06 | No private messages between unrelated users; no way to find a child by searching | §5 |
| SG-07 | Adult–child contact only through booked, platform-hosted sessions with verified tutors or school teachers; meeting links go to guardians and learners 13+ | §5 · billing.md §9c · includes/tutoring_functions.php |
| SG-08 | Ed-Connect and all EdNet pages are adults only | §5 · ADR-015 |
| SG-09 | Children never see shopping or affiliate links; affiliate links only to adults, with disclosure; every item reviewed | §5b · ADR-018 |
| SG-10 | No ads and no third-party trackers on learner pages | §3 |
| SG-11 | Text filters and a Report button on all user-generated content; reports go to the safeguarding queue with the response times in §7 | §6–§7 |
| SG-12 | Staff, tutors and judges: background checks where lawful, safeguarding training, logged access; tutors list only with the safeguarding course and a cleared check | §8 |
| SG-13 | AI: self-hosted only, hints not answers, off in assessments, no training on learner data without separate consent, disclosures escalate to the DSL | §9 · ADR-003 |
| SG-14 | Every PR touching learner features passes the feature safety checklist | §10 |

## 1. Principles

1. The child's best interests come first.
2. High-privacy, low-contact defaults.
3. No adult stranger can find or contact a child.
4. Parents and schools can see what matters; children are told in plain words what is shared.
5. When in doubt, escalate to the DSL.

## 2. Accounts and consent

| Rule | Detail |
|---|---|
| Under 13 | Account created by a guardian or school; no email needed; PIN or picture password on a trusted device |
| Verifiable parental consent | Card check, OTP to a verified guardian phone, ID check, or school-as-agent consent; recorded with policy version, method and time (`cns_consents`) |
| 13–17 | May hold own login; consent rules per market (NDPA, UK GDPR Art. 8, COPPA) |
| Consent scopes | `account`, `ai_tutor`, `voice_practice`, `portfolio_public`, `school_share:<org>` — each revocable |

## 3. Data minimisation

First name or nickname only; birth year and month (not full date); no photos of children by default; no precise location; pseudonymous IDs in analytics and AI; avatars from a curated set.

## 4. Age bands

| Band | Social | AI | Leaderboards |
|---|---|---|---|
| 5–7 | None (no text input) | Off | None public |
| 8–11 | Preset emotes and phrases only | Hints only (pre-authored first) | Class only |
| 12–14 | Moderated chat, off by default, guardian opt-in | AI tutor if guardian enables | Class, league |
| 15–18 | Moderated chat and forums (opt-in) | AI tutor if enabled | Regional (display names) |

## 5. Communication limits

- No private messages between unrelated users.
- Matchmaking only within band; friends need guardian or school approval.
- Teachers message classes, visible to the school; tutor contact only through booked, platform-hosted sessions, recorded with consent or with a guardian present.
- Ed-Connect (communities, mentoring, jobs) is adults only.

## 5b. Resource Hub and affiliate rules

- Children never see shopping or affiliate links; learners see only items granted to their library.
- Every item passes an age-suitability review; software and ed-tools also pass a privacy review (no ads to children, no data collection without proper consent).
- Affiliate links are shown only to signed-in adults, always with a disclosure; no child data is ever sent to partners. Full policy: [resource-hub.md §4](./resource-hub.md).

## 6. Moderation and reporting

- Text filters on every user-generated text; AI safety classifier on AI inputs and outputs.
- A **Report** button on every user-generated item, game, profile and message.
- Reports go to the safeguarding queue (`/admin/safeguarding`).

## 7. Response times

| Signal | Response |
|---|---|
| Possible risk of harm to a child (including AI-detected disclosure) | DSL review within **1 hour**, 24/7 |
| Inappropriate content or behaviour | Triage within **4 hours** |
| Other reports | Within **24 hours** |

Actions: hide content, warn, restrict, suspend, block, contact guardian/school, refer to authorities where the law requires. Evidence preserved; every action recorded in `sg_case_actions`.

## 8. Staff, tutors and judges

Background checks where lawfully available; safeguarding training before access and yearly; named DSL and deputy; access to learner data logged; tutors need a valid safeguarding certificate (EdNet) and a cleared check before listing.

## 9. AI limits

Self-hosted models only; no learner data used for training without separate guardian consent; Socratic hints, not answers; AI disabled in assessments; disclosures escalate to the DSL with a fixed supportive message (PROMPT_LOG.md B.9); conversations kept 30 days for safety review.

## 10. Feature safety checklist (every PR touching learner features)

- [ ] Works within band rules (§4)
- [ ] No new way for unrelated users to contact a child
- [ ] No new personal data collected, or DPIA updated
- [ ] Report button where user-generated content appears
- [ ] Parent visibility considered
- [ ] Tested with band 1–2 accounts

## 11. Laws and codes

Nigeria Data Protection Act 2023 · UK GDPR and Age Appropriate Design Code · EU GDPR · US COPPA · Ghana DPA 2012 · Kenya DPA 2019 · South Africa POPIA · Google Play Families policy.

## 12. Incident steps

Contain → preserve evidence → DSL decision → inform guardian/school as appropriate → report to authorities/regulator when required (NDPC within 72 h for personal-data breaches) → post-incident review within 5 business days.

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-19-nov-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| SF-01 | SG-01: under-13s never self-register; created by a guardian or school; PIN or pictures on a trusted device | ✅ | 0.7 | `config/auth.php` · `includes/profile_functions.php` · `includes/classroom_functions.php` |
| SF-02 | SG-02: consent recorded with policy version, method, time and a granted/withdrawn trail; minors need active consent to study | ✅ | 0.7 | `includes/consent_functions.php` · `includes/authz_functions.php` · `tests/Unit/ConsentFunctionsTest.php` |
| SF-03 | SG-02: school-as-agent consent when a school provisions a learner | ✅ | 0.7 | `includes/classroom_functions.php` |
| SF-04 | SG-02: guardians see and revoke each consent scope; features switch off at once | ☐ | 1.5 | `public/parent/consent.php` · `public/handlers/parent-consent-revoke.php` |
| SF-05 | SG-03: 13–17s hold their own login after guardian approval | ✅ | 0.7 | `public/parent-consent.php` · `public/handlers/parent-consent.php` |
| SF-06 | SG-04: first name, birth year and month, curated avatars, pseudonymous IDs | ✅ | 0.7 | `includes/profile_functions.php` |
| SF-07 | SG-05: learner pages follow the age band (type size, targets, read-aloud) | ✅ | 0.5 | `config/bands.php` · `public/assets/css/bands.css` · `templates/partials/band-theme.php` |
| SF-08 | SG-05: social, AI and leaderboard rules per band — built: leagues by band (none under 8, class table 8–11), AI helper questions only 12–17 with a guardian switch | ◐ | 2.2 | `includes/gamification_functions.php` |
| SF-09 | SG-06: children can't add phone numbers or be found by search | ✅ | 0.7 | `includes/auth_functions.php` · `includes/site_functions.php` |
| SF-10 | SG-07: adult–child contact only in booked sessions; meeting links to guardians and learners 13+ | ✅ | 4.1 | `includes/tutoring_functions.php` · `includes/marketplace_functions.php` |
| SF-11 | SG-08: EdNet pages are adults only | ✅ | 2.4 | `config/dashboards.json` · `includes/ednet_cpd_functions.php` |
| SF-12 | SG-09: affiliate links only for signed-in adults | ✅ | 2.7 | `includes/resourcehub_functions.php` |
| SF-13 | SG-10: no ads or third-party trackers (CSP allows only our own scripts) | ✅ | 0.3 | `config/security.php` |
| SF-14 | SG-11: Report a concern (children and adults); reports open safeguarding cases | ✅ | 0.10 | `includes/safeguarding_functions.php` · `public/handlers/safety-report.php` · `templates/partials/report-concern.php` |
| SF-15 | SG-11: safeguarding queue with 1 h / 4 h / 24 h response times and paging | ✅ | 0.10 | `public/handlers/safeguarding-action.php` · `public/safeguarding/index.php` · `docs/runbooks/safeguarding-sla-breach.md` |
| SF-16 | SG-12: tutors list only with the safeguarding course — built: required courses and tiers; left: recording a cleared background check | ◐ | 4.1 | `includes/marketplace_functions.php` |
| SF-17 | SG-13: AI rules (self-hosted, hints not answers, off in assessments, disclosures to the DSL) — built in the study helper; left: the safety classifier on the gateway | ◐ | 2.3 | `includes/ai_functions.php` |
| SF-18 | SG-14: safeguarding checklist in the pull request template | ☐ | L.1 | `.github/pull_request_template.md` |
| SF-19 | Lockouts and sign-in alerts reach guardians | ✅ | 0.7 | `includes/profile_functions.php` · `templates/emails/child-locked.php` |
