# IQSkool — Security

> Owner: Tech lead (security owner) · Last reviewed: 2026-11-18 · Status: Current
> Purpose: threat model, controls, secrets, incident steps and review checklist. Sign-in flows are canonical in [auth-guide.md](./auth-guide.md); child-safety rules in [safeguarding-and-child-safety.md §0](./safeguarding-and-child-safety.md) (SG-IDs). Related: [ARCHITECTURE.md §15](./ARCHITECTURE.md) · [privacy-engineering.md](./privacy-engineering.md) · [observability.md](./observability.md)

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
| User HTML/JS (TechKids web labs) | App origin | Served only from `iqskoolusercontent.com` in a sandboxed iframe |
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
