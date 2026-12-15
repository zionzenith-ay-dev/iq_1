# IQSkool — Security and QA Checklist

> Owner: Tech lead (security owner) with the QA engineer · Last reviewed: 2026-12-03 · Status: Current
> Purpose: the full list of what must be checked, how to check it, and how often, for a multi-role edtech SaaS that holds
> children's data and moves money. It covers code, sign-in, role scope, children and privacy, payments, data, APIs, the
> browser, DevOps, infrastructure, operations, admin and staff, attacks and exploits, AI, functional QA and the release gate.
> Related: [security.md](security.md) (threat model and controls) · [auth-guide.md](auth-guide.md) ·
> [roles.md](roles.md) · [qa-guide.md](qa-guide.md) (device and role matrices) · [launch-checklist.md](launch-checklist.md) ·
> [release-management.md](release-management.md) · [paystack-integration.md](paystack-integration.md) ·
> [safeguarding-and-child-safety.md](safeguarding-and-child-safety.md) · [runbooks/README.md](runbooks/README.md)

---

## 0. How to use this checklist

- **Status:** ✅ built and covered by an automated check · ◐ partly built, or checked by hand only · ☐ to do, or to verify before launch.
- **Severity of a failed item:**
  - **S1:** children's safety, money, or a data leak. Stop the release, fix now, follow the incident runbook if it is live.
  - **S2:** a security control missing or a core journey broken. Fix before the release.
  - **S3:** hardening or polish. Schedule it.
- **When:**
  - **PR:** every pull request (CI and the reviewer).
  - **Release:** before every production release.
  - **Launch:** before general availability.
  - **Monthly / Quarterly / Yearly:** on the operations calendar (§17).
- **Evidence:** CI runs, test names and screenshots go in the release ticket. A ☐ item that is accepted as a risk needs
  the owner's name and a date.
- **Automated today:** each item names the check that covers it:
  - `composer lint`, PHPUnit (unit + page feature tests) and `scripts/check-architecture.php`;
  - `scripts/smoke-test.php`, `scripts/auth-smoke.php` (41 sign-in-and-use journeys, including tenant isolation) and Playwright (`tests/E2E`);
  - `scripts/a11y-check.js` (axe), `composer audit`, PHPStan and php-cs-fixer;
  - the generated-doc checks.

---

## 1. Code (secure coding)

| ID | Check | How to verify | Status |
|---|---|---|---|
| SQ-C01 | SQL only through PDO with `?` placeholders; no user input concatenated into SQL; dynamic fragments marked `// sql: fixed fragment` | `scripts/check-architecture.php` (CI); review | ✅ |
| SQ-C02 | SQL lives only in `includes/`; pages and handlers call functions | Architecture check | ✅ |
| SQ-C03 | Every dynamic value in HTML goes through `e()`; JSON through `api_json()`; no `echo $var` of user data | Review; grep for `<?= $` without `e(`; page tests | ◐ |
| SQ-C04 | No inline `<script>`, `style=""` or `on*=` handlers (strict CSP) | `PageTestCase::assertHtmlPage` on every page test | ✅ |
| SQ-C05 | Every state change is a POST with a CSRF token (`require_post()`, `csrf_field()`) | Handler review; auth-smoke posts without a token are refused | ✅ |
| SQ-C06 | Input validated with allow-lists (types, enums, lengths, ranges); amounts are integers in kobo | Unit tests per module (e.g. `EtutorPayFunctionsTest`, `KycFunctionsTest`) | ✅ |
| SQ-C07 | Money is never a float; splits add up exactly (cumulative rounding) | `EscrowFunctionsTest`, `EtutorPayFunctionsTest` | ✅ |
| SQ-C08 | Uploads: size limit, type from file content (`finfo`), never the client's name or MIME; stored outside the web root with a random name; served with `Content-Disposition: attachment` and `nosniff` | KYC document flow (journey 39); review other upload paths | ◐ |
| SQ-C09 | No `eval`, `assert` with strings, `unserialize` of user data, `extract()`, backticks or `shell_exec` on input | `scripts/check-architecture.php` rule 6 (tokenised: `eval`, shell functions, backticks, `assert`, `extract($_…)`, `unserialize` without `allowed_classes => false`) in CI | ✅ |
| SQ-C10 | Redirect targets are allow-listed (`back` parameters, OAuth `next`); no open redirects | Handler review; auth-smoke | ◐ |
| SQ-C11 | Errors never show stack traces to users (`APP_DEBUG=0` outside local); logs carry a request id | Smoke test checks for PHP error text | ✅ |
| SQ-C12 | No secrets, personal data, tokens, card data or ID numbers in logs | Review of `app_log` calls; log sampling monthly | ◐ |
| SQ-C13 | Sensitive fields are encrypted with libsodium (`auth_encrypt`): phone, bank account, ID number, KYC documents | Journeys 39 and 40 check the stored bytes are not plain | ✅ |
| SQ-C14 | Comparisons of secrets use `hash_equals`; tokens from `random_bytes` | Review | ✅ |
| SQ-C15 | Race-prone writes (seats, payouts, credits, ratings) use transactions, `FOR UPDATE`, unique keys or `INSERT IGNORE` | Review; repeat-run checks in auth-smoke (payout runs are idempotent) | ✅ |
| SQ-C16 | Migrations are append-only (never edit an applied one); run twice in CI to prove they are idempotent | CI "Migrate a fresh database (twice)" | ✅ |
| SQ-C17 | Static analysis and code style | PHPStan and php-cs-fixer in CI, blocking (job `static`) | ✅ |
| SQ-C18 | Dependency vulnerabilities | `composer audit` in CI | ✅ |
| SQ-C19 | Secret scanning on every push (gitleaks or GitHub secret scanning) | gitleaks over the whole history on every pull request and push to main (job `secrets`, `.gitleaks.toml`) | ✅ |
| SQ-C20 | Two-person review for high-risk PRs (auth, money, children, personal data, uploads, code runner) | Branch protection plus [security.md §6](security.md) | ◐ |
| SQ-C21 | No third-party AI APIs; children never see shopping or affiliate links | Review; AI guard tests | ✅ |

## 2. Authentication and sessions

| ID | Check | How to verify | Status |
|---|---|---|---|
| SQ-A01 | Passwords hashed with Argon2id; minimum 10 characters; common-password rules | `AuthFunctionsTest` | ✅ |
| SQ-A02 | Lockout after 8 failed sign-ins for 15 minutes; rate limits per IP and per account | auth-smoke lockout journey | ✅ |
| SQ-A03 | Same message for wrong email and wrong password (no account enumeration); same for "forgot password" | auth-smoke; manual | ✅ |
| SQ-A04 | Session id regenerated at sign-in, role switch and child login; cleared at sign-out | Review (`session_regenerate_id`) | ✅ |
| SQ-A05 | Session cookie Secure (HTTPS), HttpOnly, SameSite=Lax; `__Host-` prefix in production | `config/security.php` adds `__Host-` whenever APP_URL is HTTPS; `SecurityFunctionsTest` | ✅ |
| SQ-A06 | Idle timeouts: staff 30 min, children 60 min, others 12 h | `current_user()` idle check | ✅ |
| SQ-A07 | Staff and school admins use a second step (TOTP); no way round it except demo accounts on local/staging | auth-smoke staff journey | ✅ |
| SQ-A08 | Email verification and password-reset tokens: single use, hashed at rest, short life (reset 30 min) | `AuthFunctionsTest`; auth-smoke | ✅ |
| SQ-A09 | Password reset links built from `APP_URL`, never the request's Host header | Review of mail links | ✅ |
| SQ-A10 | Children under 13: picture or PIN only on a guardian-trusted device; 5 tries then 15 min lock | Child-login journeys | ✅ |
| SQ-A11 | Students 13–17 need guardian consent before they can sign in | Consent journey | ✅ |
| SQ-A12 | Social sign-in: `state` and PKCE checked, email verified by the provider, no account linking by email alone without proof | `OauthFunctionsTest` | ✅ |
| SQ-A13 | Phone OTP: 6 digits, short life, limited tries and resends per IP **and per number** (SMS pumping) | Per IP (handlers), per number per hour and per day, wrong codes per number across reissued codes, country allow-list `OTP_COUNTRIES` (`includes/auth_functions.php`); auth-smoke phone journey, `AuthFunctionsTest` | ✅ |
| SQ-A14 | Sign-in alerts on a new device, and a list of devices the user can sign out | Devices page | ◐ |
| SQ-A15 | Bot protection (Turnstile or similar) on register, sign-in and reset after repeated failures | Honeypot plus minimum form time on sign-up, sign-in, reset, phone sign-in, contact and newsletter; Cloudflare Turnstile on sign-up and after 3 failures once `TURNSTILE_*` keys are set (`bot_check()`); `SecurityFunctionsTest` | ◐ (add the Turnstile keys) |
| SQ-A16 | Demo sign-in and the developer hub exist only on local and staging; staging needs `DEV_ACCESS_KEY`; 404 in production | `Dev_LoginPageTest`, `Dev_IndexPageTest`, journey 35 | ✅ |
| SQ-A17 | Demo accounts are not seeded in production (`db-seed.php --demo` refuses) and their password is changed on any shared staging | Seed script; staging setup | ✅ / ◐ |

## 3. Roles and scope (who can see and do what)

Every page, handler and API endpoint calls `require_role()` and `can()`. Access is denied unless something allows it.
For **each role**, test both the allowed and the **denied** cases, including another user's id in the URL or the form (IDOR).

| ID | Role | Must be able to | Must NOT be able to (test each) | Status |
|---|---|---|---|---|
| SQ-R01 | Visitor (signed out) | Public pages, sign-up, sign-in, verify a certificate, join link | Any `/learn`, `/parent`, `/teach`, `/tutor`, `/school`, `/admin`, `/finance` page or handler (redirect to sign-in); any `/api/v1` data without a token | ✅ smoke test |
| SQ-R02 | Child (under 13, PIN or picture) | Own learning, games, Olympiad, reports | Search for or message other people; see prices or checkout; see affiliate links; change account settings; see another child's work | ✅ |
| SQ-R03 | Student 13–17 | Own learning; ask a parent to pay | Pay; see adult EdNet spaces; contact adults directly | ✅ |
| SQ-R04 | Parent / guardian | Their own children: progress, consent, devices, purchases, eTutoring, mentoring, escrow problems, ratings | Another family's child (change the learner id); rate a class they don't pay for; approve their own refund | ✅ |
| SQ-R05 | Teacher | Their classes and learners in their organisation; eTutor links and classes | Learners outside their classes or organisation; another teacher's class; payout or KYC data of others | ✅ |
| SQ-R06 | Tutor | Their bookings, sessions, learners (guardian-approved), payouts, KYC, mentoring if approved | Other tutors' earnings or KYC; learners they don't teach; marking their own session as delivered without notes | ✅ |
| SQ-R07 | School admin | Their organisation: classes, staff, rosters, school billing | Another school's data (tenant isolation); platform settings | ✅ |
| SQ-R08 | Judge / sponsor / author | Their contests, sponsored items, their own content and earnings | Learner personal data beyond what judging needs; other authors' sales | ◐ |
| SQ-R09 | Support | Tickets, account look-up, read-only previews | Payouts, refunds approval, KYC documents, safeguarding case notes, changing roles | ◐ |
| SQ-R10 | Safeguarding | Reports, cases, moderation | Billing and payouts | ✅ |
| SQ-R11 | Finance | Orders, invoices, refunds, escrow, payouts, KYC review | Reviewing their own KYC; sending payouts they approved (two-person rule); changing platform settings | ✅ |
| SQ-R12 | Admin | Users, roles, catalogue, eTutor pricing, mentors, payouts to send | Sending payouts they approved; reading KYC documents without an audit row; skipping 2FA | ✅ |
| SQ-R13 | Game / exam manager | Games, contests, exams they manage | Learner personal data beyond results; billing | ◐ |
| SQ-R14 | API token / partner | Only the scopes granted, for their own organisation | Other organisations' data; staff endpoints; anything after the token is revoked | ◐ |
| SQ-R15 | Role switching | A user with several roles sees each role's pages only while in that role | Keeping a staff role after it is removed (sessions reloaded) | ✅ |
| SQ-R16 | Tenant isolation | Every org-scoped query filters by `org_id` from the session, never from the request | Reading or changing another organisation's rows by changing an id | ✅ (auth-smoke journey 41) |

**How to test role scope:**
1. For every handler, post as each other role and as signed out. Expect 302 to sign-in or 403, and no change in the database.
2. For every id in a URL or form, swap in an id that belongs to another family, school or tutor. Expect 404 or 403.
3. Repeat with an expired session, a revoked staff role, and a suspended account.

## 4. Children, safeguarding and privacy

| ID | Check | How to verify | Status |
|---|---|---|---|
| SQ-K01 | Verifiable guardian consent before a child's data is used; consent can be withdrawn | Consent journeys | ✅ |
| SQ-K02 | No ads, no shopping or affiliate links, no prices shown to children | Learner page tests | ✅ |
| SQ-K03 | No adult-to-child direct messaging; no discovery of children; tutors see only guardian-approved learners | Role tests (§3) | ✅ |
| SQ-K04 | Reports, moderation and safeguarding response times met (see safeguarding doc) | Safeguarding queue drill quarterly | ◐ |
| SQ-K05 | Public profiles, leaderboards and certificates show only first name or nickname and no school or location for children | Page review | ✅ |
| SQ-K06 | Shared report links are signed, expire, can be revoked, and are `noindex` with `no-referrer` | Report page tests | ✅ |
| SQ-K07 | Data minimisation: date of birth as year and month; no photos of children required | Review | ✅ |
| SQ-K08 | Data subject requests (access, export, delete) handled within the legal time; deletion cascades or anonymises | Admin data-requests page; drill quarterly | ◐ |
| SQ-K09 | Retention: logs, KYC documents, payment records and inactive accounts deleted on schedule | `scripts/retention-cleanup.php`: erased accounts (with their KYC and bank details), notifications, helper chats, newsletter rows, log files after 90 days, rate-limit counters, rejected KYC after 90 days, orphaned KYC files; `OpsFunctionsTest` | ◐ (decide the rule for long-inactive accounts; payment records are kept by law) |
| SQ-K10 | NDPA (Nigeria) registration, DPO named, privacy notice in plain language for parents and children | Legal pages | ◐ |
| SQ-K11 | Tutors and mentors who meet children are vetted (KYC plus safeguarding checks) | KYC built; safeguarding check process | ◐ |

## 5. Payments, escrow and payouts

| ID | Check | How to verify | Status |
|---|---|---|---|
| SQ-P01 | Prices and totals are computed on the server from the price book; the client never sends an amount | Checkout tests; tamper test (§13) | ✅ |
| SQ-P02 | Paystack webhooks: HMAC-SHA512 signature over the raw body; unsigned or wrong signature refused; source IPs optionally allow-listed | `PaystackFunctionsTest`; webhook journey | ✅ |
| SQ-P03 | Payment confirmed server-to-server (verify the transaction) before giving access; amount and currency matched | Webhook code review; auth-smoke | ✅ |
| SQ-P04 | Webhooks are idempotent: a replay changes nothing (unique reference) | auth-smoke repeats | ✅ |
| SQ-P05 | Tutoring money is held in escrow and released per delivered class; undelivered classes refunded | `EscrowFunctionsTest`; journey 39 | ✅ |
| SQ-P06 | Payout runs are safe to repeat (one payout per place and month) | Journeys 33, 40 | ✅ |
| SQ-P07 | Payouts: approve and send by two different people | Journey 39 | ✅ |
| SQ-P08 | Payouts only to KYC-verified educators whose bank name matches their legal name | Journey 39 | ✅ |
| SQ-P09 | Bank account changes: confirmed email, rate-limited, name enquiry, number stored encrypted, educator notified | Journey 39: email to the educator on every add or change (`templates/emails/payout-account-changed.php`) | ✅ |
| SQ-P10 | Transfer results (webhook or status check) are idempotent; failed transfers return to approved | Journey 39 | ✅ |
| SQ-P11 | Ledger balances: every transaction's entries sum to zero; daily reconciliation against Paystack settlements | Ledger checks in journeys; finance reconciliation | ◐ |
| SQ-P12 | Refunds need finance approval and go back to the original payment method | Refund journey | ✅ |
| SQ-P13 | Referral and bonus abuse: no self-referral, credits capped per learner and product, bonus needs 3+ ratings from paying families | `EtutorPayFunctionsTest`; journey 40 | ✅ |
| SQ-P14 | No card data ever touches IQSkool servers (Paystack hosted checkout) | Architecture review | ✅ |
| SQ-P15 | Live keys only in production secrets; test keys (`sk_test_`) only on staging | Deployment check | ◐ |

## 6. Data protection and storage

| ID | Check | How to verify | Status |
|---|---|---|---|
| SQ-D01 | Database not reachable from the internet; app user has only the rights it needs (no `SUPER`, no `FILE`) | `scripts/db-grants.php`: `iqs_app` (no DDL, audit log insert and read only), `iqs_migrator`, `iqs_report_ro`, all `REQUIRE SSL`; tested on MariaDB 11.8 and the app runs as `iqs_app` | ◐ (apply on the production database; keep it on a private network) |
| SQ-D02 | Encryption in transit (TLS 1.2+) and at rest (disk or volume encryption) | Accounts `REQUIRE SSL`; origin TLS 1.2+ (`infra/nginx/tls.conf`) | ◐ (database TLS certificates and disk encryption at the host) |
| SQ-D03 | `APP_KEY` from the secret manager; rotation plan (re-encrypt fields) documented | Runbook | ◐ |
| SQ-D04 | Private files (`storage/private`, uploads) outside the web root and git-ignored; never served directly | `.gitignore`; smoke test for hidden paths | ✅ |
| SQ-D05 | Backups encrypted, off-site, tested by a restore every month | Backup runbook | ◐ |
| SQ-D06 | Staging uses demo or anonymised data, never a copy of production personal data | Process | ◐ |
| SQ-D07 | Exports (CSV) escape formula characters (`=`, `+`, `-`, `@`) to stop CSV injection | Every export goes through `csv_put()` / `csv_safe()` (school, gradebook, partner, audit, bank file); `SecurityFunctionsTest` | ✅ |

## 7. APIs, webhooks and integrations

| ID | Check | How to verify | Status |
|---|---|---|---|
| SQ-I01 | API tokens hashed at rest, scoped, expiring, revocable; shown once | `ApiFunctionsTest` | ✅ |
| SQ-I02 | Rate limits per token and per IP; 429 with `Retry-After` | API tests | ◐ |
| SQ-I03 | CORS closed by default; only listed origins for the public API | Header review | ◐ |
| SQ-I04 | Outgoing webhooks to partners are signed and retried with backoff; no requests to private IP ranges (SSRF) | `webhook_url_target()` (HTTPS only, no IPs or local names, DNS checked against private and reserved ranges, address pinned), no redirects; `PartnerFunctionsTest` | ✅ |
| SQ-I05 | Every incoming webhook (Paystack, Flutterwave, Stripe, Termii, WhatsApp, affiliates) checks its signature | Per-provider unit tests | ◐ |
| SQ-I06 | Third-party calls have timeouts and fail safely (payment pending, not paid) | Review | ✅ |

## 8. Browser and front end

| ID | Check | How to verify | Status |
|---|---|---|---|
| SQ-F01 | Headers: CSP `default-src 'self'`, `frame-ancestors 'none'`, HSTS (production), `nosniff`, Referrer-Policy, Permissions-Policy | `send_security_headers()`; check staging with securityheaders.com | ✅ |
| SQ-F02 | No third-party scripts on pages children use; any script is self-hosted | CSP blocks others | ✅ |
| SQ-F03 | Forms use the right `autocomplete` values; passwords and OTP fields never prefilled from old input | Page tests | ✅ |
| SQ-F04 | Private pages send `Cache-Control: no-store` (KYC, developer hub, documents) | Every signed-in page sends `Cache-Control: no-store, private` (`current_user()`), checked in auth-smoke journey 41; KYC, developer hub and health pages too | ✅ |
| SQ-F05 | `robots.txt` and `noindex` keep private areas and the developer hub out of search | `robots.txt` | ✅ |
| SQ-F06 | The service worker never caches signed-in pages for another user on a shared device | Offline E2E | ◐ |

## 9. DevOps, CI/CD and the codebase

| ID | Check | How to verify | Status |
|---|---|---|---|
| SQ-V01 | `main` protected: PRs only, CI green, review required, no force-push | Settings listed in `docs/runbooks/repo-protection.md` | ◐ (a repository admin turns them on) |
| SQ-V02 | CI runs lint, architecture, PHPUnit, smoke, auth journeys, Playwright, accessibility, dependency audit and doc checks on every pull request and every push to main | `.github/workflows/ci.yml` | ✅ |
| SQ-V03 | Static analysis and code style block merges | Job `static` has no `continue-on-error`; listed as a required check in the runbook | ✅ |
| SQ-V04 | Secret scanning and push protection on | gitleaks in CI (✅); GitHub secret scanning and push protection in `docs/runbooks/repo-protection.md` | ◐ (turn on push protection) |
| SQ-V05 | Dependabot (or Renovate) for Composer, npm, GitHub Actions and Docker images | `.github/dependabot.yml`: Composer, npm, GitHub Actions and the PHP image, weekly, grouped | ✅ |
| SQ-V06 | GitHub Actions pinned to versions; workflow permissions read-only by default | Review `ci.yml` | ◐ |
| SQ-V07 | Container images rebuilt monthly on patched base images; scanned (Trivy) | Not built | ☐ |
| SQ-V08 | Infrastructure as code (Terraform, Ansible) reviewed like code; state stored encrypted | `infra/` | ◐ |
| SQ-V09 | Separate environments (local, staging, production) with separate keys, databases and Paystack accounts | Deployment doc | ◐ |
| SQ-V10 | Deploys are repeatable and can be rolled back; migrations run once, before traffic moves | Release runbook | ◐ |
| SQ-V11 | Demo and developer tools off in production (`APP_ENV=production` refuses demo seeds; `/dev` 404) | Feature tests | ✅ |
| SQ-V12 | Production access (SSH, database) only through named accounts with MFA; no shared logins | `docs/runbooks/production-access.md`; named admins with hardware-key SSH through the bastion (`infra/ansible/site.yml`, `sshd-hardening.conf`) | ◐ (create the accounts and turn on MFA in each console) |

## 10. Infrastructure and network

| ID | Check | How to verify | Status |
|---|---|---|---|
| SQ-N01 | TLS certificates auto-renewed; TLS 1.2+ only; A rating on SSL Labs | Cloudflare edge certificates and origin certificate, Full (strict), TLS 1.2 minimum (`infra/terraform/security.tf`, `infra/nginx/tls.conf`) | ◐ (apply, then check SSL Labs monthly) |
| SQ-N02 | Firewall: only 80/443 public; SSH by key from a bastion or VPN; database and Redis private | ufw: deny by default, HTTPS only from Cloudflare ranges, SSH only from the bastion; authenticated origin pulls (`infra/ansible/site.yml`) | ◐ (apply on the servers) |
| SQ-N03 | Operating system and PHP patched (security updates within 7 days for critical) | Unattended security upgrades turned on, fail2ban jails for SSH and nginx (`infra/ansible/site.yml`, `files/jail.local`) | ◐ (apply on the servers) |
| SQ-N04 | CDN or WAF in front; DDoS protection; rate limits at the edge for sign-in and OTP | Cloudflare managed and OWASP WAF rules, custom rules and edge rate limits (`infra/terraform/security.tf`); nginx `limit_req` on sign-in, OTP and form endpoints (`infra/docker/nginx/default.conf`) | ◐ (apply in Cloudflare) |
| SQ-N05 | DNS: no dangling records (subdomain takeover); CAA records; DNSSEC where possible | CAA records in `infra/terraform/security.tf`; every record is in Terraform, so none is left dangling | ◐ (apply; turn on DNSSEC in Cloudflare) |
| SQ-N06 | Email: SPF, DKIM and DMARC (`p=quarantine` or stricter) for iqskool.com | SPF, DMARC (`p=quarantine`) and DKIM records in `infra/terraform/security.tf` | ◐ (add the mail provider’s DKIM keys and apply) |
| SQ-N07 | Code runner and user web labs isolated (separate domain, sandbox, no network) | Security design | ◐ |
| SQ-N08 | PHP hardened: `expose_php=Off`, `display_errors=Off`, `allow_url_include=Off`, upload limits set | `infra/docker`, Ansible | ◐ |

## 11. Operations

| ID | Check | How to verify | Status |
|---|---|---|---|
| SQ-O01 | Uptime monitoring of the site, API and webhooks; status page | `/status`; monitoring setup | ◐ |
| SQ-O02 | Alerts on errors, failed jobs, failed payments, webhook failures, payout failures, queue backlog and disk | `scripts/ops-check.php` every 5 minutes emails `OPS_ALERT_EMAIL` (late or failing jobs, failed payouts, stuck payments, webhook and queue failures, disk, error spikes); Loki rules in `infra/monitoring/alerts/`; `OpsFunctionsTest` | ✅ |
| SQ-O03 | Scheduled jobs (escrow releases hourly, eTutor payouts on the 1st, renewals, retention) monitored with a heartbeat | Every cron job runs through `scripts/cron.php` (heartbeat in `sys_job_heartbeats`, no overlap); `ops-check` alerts on late or failing jobs | ✅ |
| SQ-O04 | Logs centralised and kept 90 days (security logs 1 year); searchable by request id | App logs are JSON with request ids; `infra/monitoring/promtail/promtail.yml` ships app, cron, nginx and SSH logs to Loki; servers keep 90 days | ◐ (stand up Loki and set 1-year retention for security logs) |
| SQ-O05 | Incident response: on-call rota, severity levels, runbooks, NDPC notice within 72 h for personal data breaches | `docs/runbooks`; yearly drill | ◐ |
| SQ-O06 | Restore drill monthly; disaster recovery targets written down (RPO, RTO) and tested yearly | Backup runbook | ◐ |
| SQ-O07 | Capacity and load tests before exam seasons and the Olympiad (peak sign-ins, CBT, live classes) | `scripts/load-test.php` (baseline: 1,314 requests/s, p95 28 ms locally) and k6 scenarios in `infra/load-tests/k6/` | ◐ (run k6 on staging before the first exam season) |
| SQ-O08 | Support can see a user's status and help without seeing passwords, ID numbers or full bank numbers | Support pages | ✅ |
| SQ-O09 | Costs and third-party quotas watched (SMS, email, Paystack fees, storage) | Monthly finance review | ☐ |

## 12. Admin and staff console

| ID | Check | How to verify | Status |
|---|---|---|---|
| SQ-M01 | Every staff account has 2FA; staff sessions time out after 30 minutes idle | Staff journey | ✅ |
| SQ-M02 | Least privilege: each staff role sees only its pages (§3); admins can't approve and send the same payout | Role tests; journey 39 | ✅ |
| SQ-M03 | Every sensitive action is in the audit log with who, what, when and from where: role changes, refunds, payouts, KYC downloads and decisions, price changes, broadcasts, data exports, previews | `aud_audit_log` checks in journeys | ✅ |
| SQ-M04 | Audit log is append-only for the app (no update or delete rights) and kept at least 2 years | `scripts/db-grants.php` gives `iqs_app` SELECT and INSERT only on the audit log (tested on MariaDB: UPDATE, DELETE and DROP refused); live once the accounts are created (§18 item 7) | ◐ |
| SQ-M05 | "Preview a role" is read-only and audited | Admin preview tests | ✅ |
| SQ-M06 | Price, share and feature changes are validated with limits and audited (eTutor pricing caps shares at 90%) | Journey 40 | ✅ |
| SQ-M07 | Broadcasts to users need a second person to approve when sent to all users or to children | Broadcast flow | ◐ |
| SQ-M08 | Staff joiners and leavers: accounts and roles removed the same day; developer key rotated when a developer leaves | Quarterly access review | ◐ |
| SQ-M09 | Break-glass access documented, time-limited and reviewed | `docs/runbooks/production-access.md` (break-glass: root password and recovery key sealed in the vault; use pages the tech lead, is logged with the reason, and both are rotated afterwards) | ✅ |

## 13. Attacks and exploits to test

Run these by hand on staging before launch and after big changes, and as part of the yearly external penetration test.
Map: OWASP Top 10 (web), OWASP API Security Top 10, OWASP ASVS level 2 (level 3 for sign-in, payments and consent).

| ID | Attack | What to try | Expected | Status |
|---|---|---|---|---|
| SQ-X01 | SQL injection | `' OR 1=1 --`, `UNION SELECT` in every field, filter and sort parameter | No change in behaviour; no SQL errors | ✅ by design (C01) |
| SQ-X02 | Stored and reflected XSS | `<script>`, `"><img src=x onerror=…>`, `javascript:` links in names, bios, class titles, comments, ratings, search | Escaped text; CSP blocks scripts | ✅ |
| SQ-X03 | CSRF | Submit a handler form from another site without the token | 403 or redirect; nothing changed | ✅ |
| SQ-X04 | IDOR / broken object access | Change `learner`, `offer`, `user`, `invoice`, `payout`, `booking` ids to another family's or tutor's | 404/403 | ✅ (keep adding per handler) |
| SQ-X05 | Privilege escalation | Post `role=admin` or extra fields at registration and on profile forms (mass assignment); call staff handlers as a parent | Ignored or refused | ✅ |
| SQ-X06 | Credential stuffing and brute force | Many passwords for one account; one password for many accounts; many OTPs and PINs | Lockouts, rate limits, alerts | ◐ (bot protection SQ-A15) |
| SQ-X07 | Account takeover by reset | Reset with a changed Host header; reuse a reset link; use an expired link | Links use `APP_URL`; single use; expiry | ✅ |
| SQ-X08 | Session attacks | Fixation (set a session id before sign-in), theft over HTTP, reuse after sign-out | Id changes at sign-in; Secure cookie; destroyed at sign-out | ✅ |
| SQ-X09 | Open redirect | `?next=https://evil.example`, `back=//evil.example` | Only allow-listed paths | ◐ |
| SQ-X10 | Price and amount tampering | Change `amount`, `months`, `price_band` or `kind` in checkout and eTutor forms; negative or huge numbers | Server price only; allow-listed values | ✅ |
| SQ-X11 | Webhook spoofing and replay | Post a fake Paystack event; replay a real one; change the amount | Bad signature refused; replay does nothing | ✅ |
| SQ-X12 | Race conditions | Two requests at once for the last class seat, the same payout send, the same rating, the same coupon | Exactly one succeeds | ✅ (seats, payouts, ratings) / ◐ (coupons) |
| SQ-X13 | Business-logic abuse | Self-referral through your own link; rating your own class; marking undelivered lessons delivered; KYC with someone else's bank account; split payouts under the minimum | Refused or flagged; finance review | ✅ / ◐ |
| SQ-X14 | File upload abuse | PHP file renamed `.png`, polyglot PDF, 50 MB file, SVG with script, zip bomb | Refused by content check and size; never executed; downloaded as attachment | ✅ (KYC) / ◐ (other uploads) |
| SQ-X15 | Path traversal | `../../.env` in file, document and download parameters | Only stored random names are used | ✅ |
| SQ-X16 | SSRF | URLs pointing at `169.254.169.254`, `localhost` or private ranges in any URL field (webhooks, avatars, links) | Refused | ✅ (`PartnerFunctionsTest`) |
| SQ-X17 | Hidden files and backups | `/.env`, `/.git/`, `/composer.json`, `/storage/`, `*.bak`, `/phpinfo.php` | 403/404 | ✅ smoke test |
| SQ-X18 | Clickjacking | Frame any page | Blocked (`frame-ancestors 'none'`, `X-Frame-Options`) | ✅ |
| SQ-X19 | Email and SMS abuse | Header injection in names; SMS pumping by repeated OTP to premium numbers | Names sanitised; per-number and per-IP OTP limits; country allow-list | ✅ |
| SQ-X20 | Denial of service | Very large forms, deep JSON, slow requests, expensive searches, regex with catastrophic backtracking | Limits at the edge and in PHP; timeouts | ◐ |
| SQ-X21 | User enumeration | Compare responses and timings for known and unknown emails on sign-in, register, reset, child login | Same response | ✅ |
| SQ-X22 | Developer and demo surfaces | Find `/dev`, `/dev/login`, `/dev/paystack` in production; guess the developer key | 404 in production; key needs 16+ characters; 5 tries per 15 min; attempts audited | ✅ |
| SQ-X23 | Supply chain | Malicious package or GitHub Action version | Lock files committed; `composer audit`; pinned actions; review new dependencies | ◐ |
| SQ-X24 | Social engineering of support | Caller asks to change a parent's email or bank account | Changes only by the account holder after verification; support can't change bank or KYC | ✅ |
| SQ-X25 | AI prompt injection | Learner or content text that tells the helper to reveal data or break rules | Self-hosted model, guards on input and output, no tools with data access | ◐ |

## 14. AI features (self-hosted only)

| ID | Check | How to verify | Status |
|---|---|---|---|
| SQ-L01 | No third-party AI APIs; models run on IQSkool servers | Config review | ✅ |
| SQ-L02 | Inputs and outputs filtered for children (topics, personal data, links) | AI guard tests | ◐ |
| SQ-L03 | Answers grounded in IQSkool content; refusal on unsafe requests; evals before each model change | AI evals | ◐ |
| SQ-L04 | No learner names or ids sent to the model (pseudonymous ids) | Review | ◐ |

## 15. Functional QA

| ID | Area | What to check | How | Status |
|---|---|---|---|---|
| SQ-Q01 | Sign-up and sign-in for every role | Email, phone, social, child PIN/picture, class code; consent; staff 2FA | auth-smoke, Playwright | ✅ |
| SQ-Q02 | Learning | StudyMate (diagnostic, roadmap, practice, review, quizzes), TechKids, ExamPrep CBT, library | Page tests, Playwright | ✅ |
| SQ-Q03 | Games and Olympiad | Each game's rules, scoring, leaderboards, contests opening and closing on time | Unit tests per game; journeys | ✅ |
| SQ-Q04 | Money | Every checkout type, renewals, refunds, escrow, payouts, KYC, eTutor shares and bonus | Journeys 13, 14, 33, 39, 40 | ✅ |
| SQ-Q05 | Educators | eTutor links and classes, live classroom, tutoring sessions, mentoring, appraisal, CPD | Journeys | ✅ |
| SQ-Q06 | Schools | Rosters (CSV), classes, school billing | Journeys | ✅ |
| SQ-Q07 | Staff consoles | Admin, finance, support, safeguarding, game and exam managers | Page tests; journeys | ✅ |
| SQ-Q08 | Notifications | Email, SMS, in-app: right person, right language, unsubscribe where required, nothing to children's email | Mail sink checks | ◐ |
| SQ-Q09 | Offline and low bandwidth | Practice works offline and syncs; pages usable on 3G | Offline E2E; throttled manual run | ◐ |
| SQ-Q10 | Content | Every subject and course has the planned topics, correct answers and explanations | `composer content`; subject-matter review | ◐ |
| SQ-Q11 | Data migration | Fresh install and upgrade from the previous release both work; migrations idempotent | CI migrates twice | ✅ |
| SQ-Q12 | Regression pack | The full suite plus the manual regression list in qa-guide.md §7 | Before every release | ✅ |

## 16. Usability, accessibility and performance

| ID | Check | How to verify | Status |
|---|---|---|---|
| SQ-U01 | WCAG 2.2 AA on public, learner, parent, educator and staff pages, light and dark, desktop and phone | `scripts/a11y-check.js` (axe) in CI | ✅ |
| SQ-U02 | Keyboard only and screen reader (NVDA, VoiceOver, TalkBack) on the main journeys | Manual, each release | ◐ |
| SQ-U03 | Works at 320 px wide with no horizontal scroll; tap targets 44 px | Playwright phone project | ✅ |
| SQ-U04 | Pages load in under 2.5 s (LCP) on a mid-range Android on 3G; page weight budget | Lighthouse monthly | ◐ |
| SQ-U05 | Server response p95 under 500 ms at expected peak | Local baseline p95 28 ms (`docs/cost-and-capacity.md` §3) | ◐ (confirm at expected peak on staging) |
| SQ-U06 | Plain-language copy; errors say what to do next | Content review | ✅ |

## 17. Schedule

| When | What |
|---|---|
| Every PR | CI green (§9 V02); security review for high-risk PRs (C20); role denied-case tests for new handlers (§3) |
| Every release | Full suite, manual regression pack, attack spot-checks X02, X04, X10, X12 on changed areas, release notes |
| Monthly | Dependency updates, restore drill, log sampling for secrets, TLS and header scan, Lighthouse, cost review |
| Quarterly | Access review (staff, production, developer key), safeguarding drill, data-request drill, DNS review |
| Yearly | External penetration test, incident drill, DR test, policy review, staff security training |
| Before launch | Every ☐ above closed or signed off as an accepted risk; [launch-checklist.md](launch-checklist.md) signed |

## 18. Open items before launch (from the ☐ and ◐ rows)

Updated 2026-12-03. The code and configuration for every item below is written and tested; what is left needs an
owner's account, a console or a server, so it is listed by who does it.

**Repository admin (GitHub settings, `docs/runbooks/repo-protection.md`):**
1. Protect `main`: pull requests only, 1 review, the four CI jobs required, no force-push (V01).
2. Turn on secret scanning with push protection, Dependabot alerts and security updates (V04).

**Cloudflare and DNS (`infra/terraform/security.tf`, then `terraform apply`):**
3. WAF managed and OWASP rules, custom rules, edge rate limits, Full (strict) TLS, authenticated origin pulls (N01, N04).
4. Turnstile site and secret keys into `TURNSTILE_SITE_KEY` / `TURNSTILE_SECRET` (A15).
5. SPF, DKIM (from the mail provider), DMARC and CAA records; DNSSEC on (N05, N06).

**Servers (`infra/ansible/site.yml`, `scripts/db-grants.php`):**
6. Run the playbook with `iqs_admins` and `bastion_cidr` set: SSH hardening, fail2ban, HTTPS from Cloudflare only,
   automatic updates, production PHP settings, jobs through `scripts/cron.php`, `ops-check` every 5 minutes (N02, N03).
7. Create the database accounts from `scripts/db-grants.php`, switch `.env` to `iqs_app`, database TLS and disk
   encryption at the host (D01, D02).
8. Named accounts with MFA in every console; first access review (V12, `docs/runbooks/production-access.md`).

**Operations:**
9. Set `OPS_ALERT_EMAIL`; stand up Loki with `infra/monitoring/promtail/promtail.yml` and the alert rules; security logs
   kept 1 year (O04).
10. Run the k6 scenarios on staging at 3× expected peak before the first exam season (O07, U05).
11. Decide the rule for long-inactive accounts (K09).
12. When production images are built: rebuild monthly on patched bases and scan them with Trivy in CI (V07).
13. Monthly review of costs and quotas: SMS, email, Paystack fees, storage (O09).
