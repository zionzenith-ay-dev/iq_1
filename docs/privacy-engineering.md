# IQSkool — Privacy Engineering

> Owner: DPO + Tech lead · Last reviewed: 2026-11-19 · Status: Current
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
| In-app notifications | 180 days |
| Newsletter sign-ups (adults only) | Unconfirmed: deleted after 30 days · unsubscribed: address replaced by a one-way hash after 30 days |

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

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-19-nov-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| PV-01 | Data inventory from the schema — built: generated data dictionary checked in CI; left: a `personal`/`child_personal`/`sensitive`/`financial` tag per column, and CI failing on untagged columns | ◐ | 3.6 | `scripts/db-docs.php` · `docs/data-dictionary.md` |
| PV-02 | Phone numbers encrypted, with a keyed lookup hash; shown masked | ✅ | 0.7 | `includes/auth_functions.php` |
| PV-03 | Pseudonymous learner IDs for reports, analytics and AI | ✅ | 0.7 | `includes/profile_functions.php` · `includes/progress_functions.php` |
| PV-04 | Consent records with scope, policy version and method | ✅ | 0.7 | `includes/auth_functions.php` · `includes/classroom_functions.php` · `database/seeds/reference/policy_versions.sql` |
| PV-05 | Report share links: expiring, revocable, audited | ✅ | 1.5 | `includes/progress_functions.php` · `public/report.php` · `public/handlers/report-share-revoke.php` |
| PV-06 | Data export — built: JSON download of the account, children, progress, consents and invoices (no secrets); left: PDF and a signed link for 7 days | ◐ | 0.8 | `public/account/privacy.php` · `public/handlers/account-export-request.php` |
| PV-07 | Deletion — built: request with password, 14-day grace, cancel; left: OTP confirmation and the erasure job in every module | ◐ | 0.8 | `public/handlers/account-delete-request.php` · `includes/account_functions.php` |
| PV-08 | Daily retention job (account erasure after the grace period, notifications after 180 days, study-helper conversations after 30 days, newsletter sign-ups) | ✅ | 3.6 | `scripts/retention-cleanup.php` |
| PV-09 | Staff views of child data audited — built: support account look-ups and safeguarding consent look-ups are audited; left: read-only impersonation with a reason | ◐ | 0.10 | `includes/support_functions.php` · `includes/safeguarding_functions.php` |
| PV-10 | Partner APIs get pseudonymous IDs unless the school has consent to share names | ☐ | 3.5 | `includes/partner_functions.php` |
| PV-11 | DPIA checklist in the pull request template | ☐ | L.1 | `.github/pull_request_template.md` |
