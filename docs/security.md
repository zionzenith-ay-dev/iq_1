# IQSkool — Security

> Owner: Tech lead (security owner) · Last reviewed: 2026-11-19 · Status: Current
> Purpose: threat model, controls, secrets, incident steps and review checklist. The full checklist (code, roles, DevOps, operations, admin, attacks, QA) is [security-qa-checklist.md](./security-qa-checklist.md). Sign-in flows are canonical in [auth-guide.md](./auth-guide.md); child-safety rules in [safeguarding-and-child-safety.md §0](./safeguarding-and-child-safety.md) (SG-IDs). Related: [ARCHITECTURE.md §15](./ARCHITECTURE.md) · [privacy-engineering.md](./privacy-engineering.md) · [observability.md](./observability.md)

## 1. Threat model (top risks)

| Threat | Asset | Control |
|---|---|---|
| Account takeover (guardian, staff) | Children's data, payments | Argon2id, rate limits, 2FA (required for staff/school admins), Turnstile, session rotation, sign-in alerts |
| Adult stranger contacting a child | Child safety | No discovery, no DMs, band rules, moderation, safeguarding SLAs |
| Cross-tenant data leak | All learner data | Tenant-scoped helpers, CI check, leakage tests |
| Injection (SQL, XSS) | Everything | PDO `?` placeholders only, `e()` escaping, strict CSP, no inline scripts |
| CSRF | State changes | Token on every form and JSON write |
| Payment fraud / webhook spoofing | Revenue | Signature check, store raw, server-to-server verification, idempotency |
| Untrusted learner code | Servers | isolate sandboxes in gVisor, no network, limits, separate subnet |
| User HTML/JS (TechKids web labs) | App origin | Served only from `usercontent.iqskool.com` in a sandboxed iframe |
| AI prompt injection / data exfiltration | Learner data | Self-hosted only, no egress, input/output guards, pseudonymous IDs |
| Insider misuse | Learner data | Least privilege, audited access, break-glass, quarterly access review |
| Ransomware / data loss | Database | Encrypted off-site backups, monthly restore tests |

## 2. Controls by OWASP area (ASVS L2; L3 for auth, payments, consent)

| Area | Controls |
|---|---|
| Authentication | See [auth-guide.md](./auth-guide.md) |
| Session | Redis sessions, `__Host-` cookie, Secure, HttpOnly, SameSite, rotation, timeouts |
| Access control | `require_role()` + `can()` on every page/handler/endpoint; deny by default |
| Validation | `validate()` rules arrays; allow-lists; upload type and size checks; virus scan |
| Output | `e()` everywhere; JSON via `api_json()`; CSP `default-src 'self'` |
| Crypto | TLS 1.2+; libsodium for field encryption; KMS-managed keys; HMAC for lookups |
| Errors and logs | No stack traces to users; request IDs; no secrets or personal data in logs |
| Data protection | Minimisation, encryption at rest, retention jobs |
| Files | Private bucket + signed URLs; user content on separate domain |
| Headers | HSTS, CSP, X-Content-Type-Options, Referrer-Policy, Permissions-Policy, frame-ancestors 'none' |

## 3. Secrets

Only in environment variables / secret manager; never in the repo, logs or docs; `.env.example` holds placeholders; rotation yearly and on staff changes; gitleaks in CI.

## 4. Dependencies

Composer only for vetted libraries; `composer audit` and Dependabot in CI; critical patches within 7 days; monthly update window; PHP and MariaDB upgraded before end of life.

## 5. Incident response

Detect → triage severity → contain (rotate keys, block, feature switch off) → preserve evidence → DPO informed immediately for personal data → notify NDPC within 72 h where required, and affected guardians/schools → recover → blameless post-mortem within 5 business days. Runbooks: [runbooks/README.md](./runbooks/README.md).

## 6. Security review checklist (high-risk PRs: auth, money, children, personal data, uploads, code runner)

- [ ] Threat model updated
- [ ] Access checks and denied-case tests
- [ ] Input validated, output escaped, CSRF present
- [ ] No new secrets in code; no personal data in logs
- [ ] Rate limits on new actions
- [ ] Second reviewer approved

## 7. Programme

Pen test before GA and yearly; responsible disclosure page (`/security`) and later a bug bounty; quarterly access reviews; staff security training at onboarding and yearly.

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| SE-01 | Argon2id passwords, PINs and picture passwords; rehash on login | ✅ | 0.7 | `includes/auth_functions.php` · `includes/profile_functions.php` |
| SE-02 | Sessions: HttpOnly, SameSite=Lax, Secure on HTTPS, ID rotation, idle timeouts | ✅ | 0.3 | `includes/security_functions.php` · `config/auth.php` |
| SE-03 | CSRF token on every form; handlers are POST-only and redirect | ✅ | 0.3 | `includes/security_functions.php` · `tests/Unit/SecurityFunctionsTest.php` |
| SE-04 | Escape every output; strict CSP with no inline scripts or styles | ✅ | 0.3 | `includes/security_functions.php` · `config/security.php` · `includes/view_functions.php` |
| SE-05 | Security headers: CSP, nosniff, Referrer-Policy, Permissions-Policy, frame DENY, HSTS in production | ✅ | 0.3 | `includes/security_functions.php` |
| SE-06 | SQL only in `includes/`, `?` placeholders, WHERE on every UPDATE and DELETE — enforced in CI | ✅ | 0.3 | `scripts/check-architecture.php` · `.github/workflows/ci.yml` |
| SE-07 | Tenant-scoped query helpers | ✅ | 0.3 | `includes/db_functions.php` · `tests/Unit/DbFunctionsTest.php` |
| SE-08 | Rate limits (Redis, or the session when Redis is absent) | ✅ | 0.3 | `includes/security_functions.php` |
| SE-09 | Field encryption with libsodium and keyed lookup hashes (phone numbers, TOTP secrets) | ✅ | 0.7 | `includes/auth_functions.php` |
| SE-10 | Payment webhooks: signature check, raw event stored once, server-to-server verify, idempotent fulfilment | ✅ | 0.9 | `public/webhooks/paystack.php` · `includes/payments/paystack_functions.php` · `includes/billing_functions.php` · `tests/Feature/BillingRulesTest.php` |
| SE-11 | Dotfiles, partials and PHP source are never served | ✅ | 0.2 | `infra/docker/nginx/default.conf` · `public/.htaccess` · `scripts/smoke-test.php` |
| SE-12 | No stack traces to users; error pages carry the request ID; JSON logs without secrets | ✅ | 0.3 | `includes/bootstrap.php` · `public/errors/_error.php` |
| SE-13 | Dependency audit on every pull request | ✅ | 0.2 | `.github/workflows/ci.yml` |
| SE-14 | Uploads: type and size checks, virus scan, private bucket with signed URLs | ☐ | 1.1 | `config/storage.php` |
| SE-15 | Learner HTML and JS run only on a separate domain in a sandboxed iframe | ☐ | 1.3 | `public/assets/js/sandbox-preview.js` |
| SE-16 | Code runner in gVisor sandboxes: no network, CPU and memory limits, separate subnet | ☐ | 3.2 | `services/code-runner/worker.php` |
| SE-17 | Secret scanning (gitleaks), SAST (Semgrep) and PHPStan level 8 in CI | ☐ | L.1 | `.github/workflows/ci.yml` |
| SE-18 | Staff WebAuthn and IP allow-list | ☐ | 0.10 | `config/security.php` |
| SE-19 | Pen test before GA; `/security` responsible-disclosure page | ☐ | L.1 | `public/security.php` |
| SE-20 | Secret rotation and incident runbooks | ✅ | 3.6 | `docs/runbooks/rotate-secrets.md` · `docs/runbooks/data-breach.md` |
