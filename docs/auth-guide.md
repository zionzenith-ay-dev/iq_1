# IQSkool — Authentication Guide

> Owner: Tech lead · Last reviewed: 2026-11-18 · Status: Current
> Purpose: how people sign up, sign in and stay safe. Related: [API.md §3](./API.md) · [roles.md](./roles.md) · [safeguarding-and-child-safety.md](./safeguarding-and-child-safety.md) · `includes/auth_functions.php`

## 1. Flows

| Who | Sign-up | Sign-in | Pages |
|---|---|---|---|
| Parent / guardian | Email + password then email link, or Google / Facebook / LinkedIn | Password, social, or a **code texted to a verified phone** (`/login?with=phone`); optional 2FA | `/register`, `/verify-email`, `/login`, `/auth/oauth` |
| Teacher, private tutor | Same as parent (role chosen on `/register`); school invite optional | Same | Same |
| School or club admin | Register (organisation name) + verification by staff before seats are sold | Password or social (2FA required before go-live, step 0.10) | `/register`, `/2fa` |
| Learner 5–12 | Created by guardian (`/children/add`) or school roster | Profile picker + PIN or picture password on a **trusted device**; or class code + picture password | `/child-login`, `/class-login` |
| Learner 13–17 | Created by guardian/school, or **self-register naming a guardian**: email link, then the guardian approves on `/parent-consent` (creates or confirms the parent account) | Email + password or social, after approval | `/register`, `/parent-consent`, `/login` |
| Learner 18 | Self-register (no guardian step) | Same | Same |
| Under 13 | **Cannot self-register**; added by a parent or school | Child login (step 0.7b) | `/children/add`, `/child-login` |
| Staff, judge, sponsor, author | Invited: `scripts/create-user.php` (later `/admin/users`); never self-registered | Password + **TOTP 2FA required for staff**; no social sign-in for staff | `/login`, `/2fa` |
| Partner system | Client credentials issued by staff | OAuth2 client credentials → partner token | `/api/partner/v1/oauth-token` |

## 2. Passwords and secrets

`password_hash($p, PASSWORD_ARGON2ID)`; minimum 10 characters, checked against a common-password list; PINs (4–6 digits) and picture sequences hashed the same way; reset links single-use, 30 minutes.

## 3. Sessions

PHP sessions in Redis; cookie `__Host-iqs`, `Secure`, `HttpOnly`, `SameSite=Lax`; ID regenerated on sign-in and role change; idle timeout 30 min (staff), 12 h (learners), 30 days with "remember me" (adults); sessions listed and revocable in `/account/security` and `/parent/devices`.

## 4. Trusted devices

A guardian marks a device as trusted (`acc_devices`, 180-day cookie). Only trusted devices show the child profile picker. Guardians can revoke any device.

## 5. Two-factor

TOTP for adults (optional, required for school admins and staff); WebAuthn for staff; backup codes shown once.

## 6. Lockout and rate limits

5 wrong PINs → profile locked 15 min and guardian notified; 10 wrong passwords per 15 min per account → temporary lock; auth endpoints 20 requests per IP per 15 min; Cloudflare Turnstile on adult sign-up.

## 7. Social sign-in

Google and Apple for adults (OIDC with PKCE). Never for learners under 13.

## 8. Auth API for the Android wrapper

`POST /api/v1/auth/login` → session; `POST /api/v1/auth/app-tokens` → opaque app token (adults only, 90 days, hashed in `acc_api_tokens`). No child self-registration through the API.

## 9. Audit

Sign-ins, failed sign-ins, password/2FA changes, device trust, consent changes and impersonation are written to `aud_audit_log`.

## 10. What is built (step 0.7, 18 Nov 2026)

| Part | Where | Notes |
|---|---|---|
| Registration (parent, student 13–18, teacher, tutor, school, club) | `/register` → `handlers/register.php` → `auth_register()` | Honeypot, rate limit, password rules, terms acceptance, household / tutor / school / club organisation created with the account. An already-registered email gets an "account exists" email instead of an error (no enumeration) |
| Email verification | `/verify-email`, `acc_email_tokens` | 64-hex token, only its SHA-256 stored, single use, 24 h; resend form |
| Guardian approval (13–17) | `/parent-consent`, `cns_consents` method `guardian_email_link` | 7-day link; creates or confirms the guardian's account, links `prf_guardian_links`, activates the learner, emails the learner |
| Sign-in | `/login` → `auth_attempt_login()` | Same response for unknown email and wrong password; one Argon2id verify either way; 8 failures → 15-minute lock; per-IP and per-email limits; rehash on login |
| Sessions | `auth_login_user()`, `current_user()` | New session ID and CSRF token on sign-in, 2FA and role switch; idle timeout 30 min staff / 12 h others; `after_login` return path (local only) |
| Staff 2FA | `/2fa`, `acc_mfa_factors` | TOTP (RFC 6238, ±30 s), secret encrypted with libsodium using a key derived from `APP_KEY`; first sign-in shows the setup key; 5 wrong codes → signed out |
| Password reset | `/forgot-password`, `/reset-password` | Same answer for any email; 30-minute single-use link; clears lockout; "password changed" email |
| Social sign-in | `/auth/oauth`, `/auth/oauth/callback`, `/auth/social-complete` | Google, Facebook, LinkedIn (OAuth 2.0 code + PKCE, `state`, OIDC `nonce`); a verified provider email links to an existing account; unverified matches must use the password; staff can't use social; new users choose a role and accept terms. Buttons show only when keys are configured. `devmock` provider for local tests |
| Roles and dashboards | `auth_user_roles()`, `require_role()`, `config/dashboards.json` | Staff roles in `acc_staff_roles`; customer roles from `role_primary` + memberships; role switcher for people with several roles |
| Email | `includes/mail_functions.php`, `templates/emails/*` | `log` driver (files) or SMTP (Mailpit locally); header-injection checks |
| Tests | `tests/Feature/AuthFlowTest.php`, `scripts/auth-smoke.php` | Unit checks (TOTP vectors, encryption, password rules) and a full HTTP journey |

**Still to build:** phone OTP, class-code + picture login (needs classes, step 1.7), remember-me, `/account/security` session list, WebAuthn and IP allow-list for staff (0.10), school SSO (2.5), Apple sign-in, Cloudflare Turnstile.

### Child sign-in (step 0.7b, built 18 Nov 2026)

| Part | Where | Rules |
|---|---|---|
| Add a child | `/children/add` → `child_add()` | Parent only; first name and month/year of birth (5–17); consent recorded (`cns_consents.method = guardian_account`, migration 180); child joins the parent's household |
| Sign-in method | `acc_learner_logins` | PIN of 4–6 digits (easy PINs such as 1234 or 1111 refused) or 4 pictures from 12; Argon2id hashed; parent can change it any time (also unlocks) |
| Trusted devices | `/parent/devices`, `acc_devices` | Random 32-byte device cookie (`iqs_device`, HttpOnly, 180 days), only its SHA-256 stored; parent can remove a device; children can only sign in on a trusted device |
| Child sign-in | `/child-login` | Profile picker shows only that household's children; 5 wrong tries lock the profile for 15 minutes and email the guardians; per-device rate limit |
| Child session | `child_login_session()` | Learner dashboard only (`is_child`), 60-minute idle timeout, no adult-only pages, sign-out returns to the picker |

### Social sign-in hardening (18 Nov 2026)

- **One redirect URI** for every provider: `<APP_URL>/auth/oauth/callback` (no query string); the provider is kept in the session with `state`.
- **Google and LinkedIn:** the ID token is verified (RS256 signature against the provider's JWKS, cached 1 h; issuer; audience; expiry; nonce) before any account is touched. **Facebook:** Graph calls carry `appsecret_proof`.
- **Linking:** signed-in adults link or unlink providers on `/account/security`; a provider identity can belong to one account only; you can't unlink the last way to sign in; staff can't link.
- **Go-live check:** `php scripts/oauth-check.php --online` prints the redirect URI and compares config with each provider's discovery document.

### Phone codes (step 0.7, built 19 Nov 2026)

- **Verify a number** on `/verify-phone` (linked from `/account/security`): adults enter a number (Nigerian `080…` or `+234…`; other countries with `+` and the country code), receive a 6-digit code by SMS and confirm it. The number is stored encrypted (`phone_enc`, libsodium) with a keyed lookup hash (`phone_hash`, unique per account); screens show it masked (`+23480… 4567`). Children can't add numbers (SG-06).
- **Sign in with a code** on `/login?with=phone`: the code is sent only if an active account has that verified number, and the answer is the same either way (no account discovery). Staff still complete 2FA afterwards.
- **Codes** (`acc_otp_challenges`): 6 digits, hashed, valid 10 minutes, void after 5 wrong tries; one code per number per minute and 5 per hour; asking again voids the previous code. Settings: `config/messaging.php`.
- **SMS driver:** `SMS_DRIVER=log` writes each message to `storage/sms/` (read the newest with `composer sms:last`); `termii` sends through Termii (`TERMII_API_KEY`, `TERMII_SENDER_ID`; channel `dnd` for transactional delivery to do-not-disturb numbers). Production defaults to `termii`.

### Class-code sign-in (step 0.7, built 19 Nov 2026)

- **Teachers** create a class on `/teach/classes` (in a school or club where they are a teacher or school admin) and get a join code like `QX7-4KD` (no look-alike characters; valid 180 days; **Make a new code** retires the old one at once).
- **Adding a learner** on `/teach/class`: first name, birth month and year, and a 4-picture password. The school records consent as the guardian's agent (`school_agent`, SG-02); the learner is school-provisioned until a parent links them.
- **Learners** sign in on any school device at `/class-login`: type the code (case and dash don't matter) → tap their name → tap their 4 pictures. Wrong pictures count towards the same lockout as family sign-in (5 tries, 15 minutes); codes and attempts are rate-limited per device.
- Demo: class codes `DEM-P4B` (Bisi: star, ball, moon, lion) and `DEM-J2G` (Zainab: sunflower, orange, turtle, star) — see local-setup.md §5.

### Decisions taken while building

- Students may self-register from **13** (not only via a guardian), but only become active after guardian approval if under 18 — this keeps teen sign-up simple and consent verifiable (consent method recorded).
- Facebook and LinkedIn were added at the client's request alongside Google; they are adult-oriented, so a learner who signs up with them still goes through the age and guardian rules.
- Staff 2FA is TOTP now (works on any phone); WebAuthn follows in step 0.10.
