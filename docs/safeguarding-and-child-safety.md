# IQSkool — Safeguarding and Child Safety

> Owner: Designated Safeguarding Lead (DSL) + DPO · Last reviewed: 2026-11-18 · Status: Current
> Purpose: the rules for any feature a learner under 18 can see. Every PR touching learner features must pass the checklist in §10. Related: [privacy-engineering.md](./privacy-engineering.md) · [OPERATIONS.md P13](./OPERATIONS.md) · [ARCHITECTURE.md §12](./ARCHITECTURE.md)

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
