# IQSkool — Privacy Engineering

> Owner: DPO + Tech lead · Last reviewed: 2026-11-18 · Status: Current
> Purpose: how privacy is built into the code and data lifecycle. Related: [safeguarding-and-child-safety.md](./safeguarding-and-child-safety.md) · [DATABASE.md §13](./DATABASE.md) · [security.md](./security.md)

## 1. Data inventory

Generated from the schema by `scripts/db-docs.php`: every column tagged `personal`, `child_personal`, `sensitive`, `financial` or `none` (tags kept in migration comments). CI fails if a new column has no tag.

| Category | Examples | Where |
|---|---|---|
| Child personal | Display name, birth year/month, class, progress | `prf_`, `sm_`, `tk_`, `ep_`, `mg_`, `ol_` |
| Adult personal | Email, phone (encrypted), name | `acc_`, `org_` |
| Employee personal (EdNet) | Appraisal records | `en_appraisal*` (school-owned) |
| Financial | Payments, invoices (no card data) | `bil_` |
| Sensitive | Safeguarding cases, verification evidence refs | `sg_`, `en_educator_profiles` |

## 2. Retention (enforced by `scripts/retention-cleanup.php`, daily)

| Data | Keep |
|---|---|
| Active account data | While active |
| Inactive child accounts | Anonymised after 24 months |
| Learning events | 36 months identifiable, then aggregated |
| AI conversations | 30 days |
| Voice recordings | Not stored by default; 30 days if consented |
| Payments and invoices | 7 years (tax law) |
| Audit log | 7 years |
| Appraisal records | School HR policy (default: employment + 2 years) |

## 3. Data subject requests

| Request | Flow | Target |
|---|---|---|
| Export | `/account/privacy` → job builds JSON + PDF → signed link (7 days) | ≤ 72 h |
| Deletion | Request → OTP confirmation → 14-day grace → `learner.erasure_requested` → every module deletes/anonymises → storage prefix delete → completion in audit log | ≤ 30 days |
| Correction | Profile pages, or support | ≤ 30 days |
| Consent withdrawal | `/parent/consent` → immediate feature gating | Immediate |

## 4. Consent records

`cns_consents` with scope, policy version, method, time; revocation keeps history; policy changes trigger re-consent where needed.

## 5. Staff access

Staff can't browse learner data freely; access through support tools with a reason; every view of child data by staff is audited; impersonation read-only with reason.

## 6. Pseudonymisation

Analytics and AI use `subject_pseudo_id`; the mapping lives only in the main database; partner APIs get pseudonymous IDs unless the school has consent to share names.

## 7. DPIA checklist (new feature)

- [ ] What personal data, whose, why, legal basis
- [ ] Children affected? Band rules applied
- [ ] Minimum data; retention set
- [ ] Who can see it; sharing with third parties
- [ ] Risks and mitigations; DPO sign-off

## 8. Tests

Export completeness, deletion cascade (every prefix), retention job, consent gating, inventory matches schema.
