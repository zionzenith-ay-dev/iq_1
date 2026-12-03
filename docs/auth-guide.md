# IQSkool — Authentication Guide

> Owner: Tech lead · Last reviewed: 2026-11-19 · Status: Current
> Purpose: how people sign up, sign in and stay safe. Related: [API.md §3](./API.md) · [roles.md](./roles.md) · [safeguarding-and-child-safety.md](./safeguarding-and-child-safety.md) · `includes/auth_functions.php`

## 1. Flows

| Who | Sign-up | Sign-in | Pages |
|---|---|---|---|
| Parent / guardian | Role, name, email and **one** password (with Show) — **signed straight in**; the email is confirmed later from a banner (paying and adding a child wait for it). Or Google / Facebook / LinkedIn | Password, social, or a **code texted to a verified phone** (`/login?with=phone`); optional 2FA | `/register`, `/verify-email`, `/login`, `/auth/oauth` |
| Teacher, private tutor | Same as parent (role chosen on `/register`); school invite optional | Same | Same |
| School or club admin | Register (organisation name) + verification by staff before seats are sold | Password or social (2FA required before go-live, step 0.10) | `/register`, `/2fa` |
| Learner 5–12 | Created by guardian (`/children/add`) or school roster | Profile picker + PIN or picture password on a **trusted device**; or class code + picture password | `/child-login`, `/class-login` |
| Learner 13–17 | Created by guardian/school, or **self-register naming a guardian**: the guardian is emailed at once and approves on `/parent-consent` (creates or confirms the parent account); the learner's own email link can be clicked any time | Email + password or social, after approval | `/register`, `/parent-consent`, `/login` |
| Learner 18 | Self-register (no guardian step), signed straight in like a parent | Same | Same |
| Under 13 | **Cannot self-register**; added by a parent or school | Child login (step 0.7b) | `/children/add`, `/child-login` |
| Staff, judge, sponsor, author | Invited: `scripts/create-user.php` (later `/admin/users`); never self-registered | Password + **TOTP 2FA required for staff**; no social sign-in for staff | `/login`, `/2fa` |
| Partner system | Client credentials issued by staff | OAuth2 client credentials → partner token | `/api/partner/v1/oauth-token` |

**Sign-up without a wait (PL-044, 3 Dec 2026).** Adults and students 18+ go straight into their dashboard after `/register`; a banner asks them to confirm their email and resends the link. A confirmed email is still required before anything that involves money or a child: **paying** (`/handlers/checkout-create`) and **adding a child** (`/children/add`, `/handlers/add-child`), via `require_confirmed_email()`. Students under 18 still cannot sign in until their guardian approves. Clicking **Create account** accepts the Terms and Privacy notice (stated next to the button; `terms_accepted_at` is recorded). Set `VERIFY_EMAIL_BEFORE_USE=1` to go back to confirming the email before the first sign-in. Trade-off: registering with an address that already has an account sends its owner an email and shows "check your inbox" instead of signing in, so that response differs from a new sign-up (rate limited to 5 sign-ups an hour per connection).

**Demo role buttons (developers only: local, and staging with the developer key).** The developer hub `/dev`, linked by a small **Developers** link on the sign-in page, has one-click **Student, Parent, Tutor, Teacher, School, Admin** buttons; sessions started that way get a slim **Demo sign-in** bar to switch role (`templates/partials/demo-bar.php`, `DEMO_QUICK_ROLES`). Both use `/dev/login`, so they follow its rules: demo accounts only, developer access (`dev_access_ok()`), never in production. Real sign-in is unchanged next to them. Step-by-step demo sign-in, every account and walkthroughs: [demo-accounts.md](demo-accounts.md).

## 2. Passwords and secrets

`password_hash($p, PASSWORD_ARGON2ID)`; 10–128 characters, checked against a common-password list (`auth_password_problems()`); PINs (4–6 digits, easy PINs refused) and picture sequences hashed the same way; reset links single-use, 30 minutes. Settings: `config/auth.php`.

## 3. Sessions

PHP sessions, stored in Redis when `REDIS_URL` is set (files otherwise, e.g. on cPanel); cookie `iqs_session` (`SESSION_NAME`), `HttpOnly`, `SameSite=Lax`, `Secure` whenever `APP_URL` is HTTPS — production renames it `__Host-iqs` (step L.1). The ID is regenerated on sign-in, 2FA and role switch. Idle timeout: 30 minutes for staff, 60 minutes for child sessions, 12 hours for everyone else. **Planned:** "remember me" for adults (30 days) and a list of signed-in sessions with sign-out per session on `/account/security` (step 0.8); child devices are already listed and revocable on `/parent/devices`.

## 4. Trusted devices

A guardian marks a device as trusted (`acc_devices`, 180-day cookie). Only trusted devices show the child profile picker. Guardians can revoke any device.

## 5. Two-factor

**Built:** TOTP for staff (required; `STAFF_2FA_REQUIRED`). **Planned:** optional TOTP for every adult and required for school admins with backup codes shown once (step 0.8), WebAuthn security keys and an IP allow-list for staff (step 0.10).

## 6. Lockout and rate limits

| What | Limit (`config/auth.php`, `config/messaging.php`) |
|---|---|
| Wrong passwords | 8 in a row → account locked 15 minutes |
| Sign-in attempts | 10 per IP + email per 15 minutes |
| Registrations | 5 per IP per hour |
| Child PIN or pictures (family or class sign-in) | 5 wrong → profile locked 15 minutes, guardians emailed |
| Phone codes | 1 per number per minute, 5 per hour; 5 wrong tries void the code |
| Staff 2FA | 5 wrong codes → signed out |

Local development multiplies the limits by 10 (`rate_limit_scale`). **Planned:** Cloudflare Turnstile on adult sign-up (step L.1).

## 7. Social sign-in

Google, Facebook and LinkedIn for adults and learners aged 13+ (OAuth 2.0 code flow with PKCE; OIDC ID tokens verified for Google and LinkedIn). Never for learners under 13 or staff. Apple is planned with the iOS PWA work (step 3.5). Detail: [Social sign-in hardening](#social-sign-in-hardening-18-nov-2026).

## 8. Auth API for the Android wrapper

**Planned (step 2.6):** `POST /api/v1/auth/login` → session; `POST /api/v1/auth/app-tokens` → opaque app token (adults only, 90 days, hashed in `acc_api_tokens`). No child self-registration through the API.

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

Phone codes and class-code sign-in followed on 19 Nov 2026 (below). What is still to build is listed in the [Build map](#build-map).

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

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| AU-01 | Adult and 13+ registration with role choice, honeypot, rate limit, password rules and no account discovery | ✅ | 0.7 | `public/register.php` · `public/handlers/register.php` · `includes/auth_functions.php` · `tests/Feature/AuthFlowTest.php` |
| AU-02 | Email verification: hashed single-use token, 24 h, resend | ✅ | 0.7 | `public/verify-email.php` · `public/handlers/verify-email.php` · `templates/emails/verify-email.php` |
| AU-03 | Guardian approval for learners aged 13–17 (7-day link, creates or confirms the guardian) | ✅ | 0.7 | `public/parent-consent.php` · `public/handlers/parent-consent.php` · `templates/emails/guardian-consent.php` |
| AU-04 | Password sign-in with lockout, per-IP and per-email limits, rehash on login | ✅ | 0.7 | `public/login.php` · `public/handlers/login.php` · `includes/security_functions.php` |
| AU-05 | Password reset: same answer for any email, 30-minute link, clears lockout | ✅ | 0.7 | `public/forgot-password.php` · `public/reset-password.php` · `public/handlers/reset-password.php` · `templates/emails/password-changed.php` |
| AU-06 | Staff TOTP 2FA with encrypted secrets; 5 wrong codes sign out | ✅ | 0.7 | `public/2fa.php` · `public/handlers/two-factor.php` · `scripts/dev/totp.php` |
| AU-07 | Google, Facebook and LinkedIn sign-in (PKCE, state, nonce, verified ID tokens, appsecret_proof) | ✅ | 0.7 | `includes/oauth_functions.php` · `public/auth/oauth/index.php` · `public/auth/oauth/callback.php` · `public/auth/social-complete.php` · `tests/Feature/OauthIdTokenTest.php` · `scripts/oauth-check.php` |
| AU-08 | Link and unlink providers on the security page; never the last way in | ✅ | 0.7 | `public/account/security.php` · `public/handlers/social-unlink.php` |
| AU-09 | Parent adds a child with a PIN or picture password; consent recorded | ✅ | 0.7 | `public/children/add.php` · `public/handlers/add-child.php` · `includes/profile_functions.php` · `templates/partials/child-secret.php` |
| AU-10 | Trusted devices: 180-day hashed device cookie, list and remove | ✅ | 0.7 | `public/parent/devices.php` · `public/handlers/trust-device.php` · `public/handlers/device-revoke.php` |
| AU-11 | Child sign-in on a trusted device; 5 wrong tries lock 15 minutes and email guardians | ✅ | 0.7 | `public/child-login.php` · `public/handlers/child-login.php` · `templates/emails/child-locked.php` |
| AU-12 | Verify a phone number by SMS code; encrypted number with lookup hash | ✅ | 0.7 | `public/verify-phone.php` · `public/handlers/verify-phone.php` · `includes/notify_functions.php` · `config/messaging.php` · `scripts/dev/sms-last.php` |
| AU-13 | Sign in with a code texted to a verified phone | ✅ | 0.7 | `public/handlers/login-phone.php` · `includes/auth_functions.php` |
| AU-14 | Class-code sign-in for school-provisioned learners | ✅ | 0.7 | `public/class-login.php` · `public/handlers/class-login.php` · `includes/classroom_functions.php` · `tests/Unit/ClassroomFunctionsTest.php` |
| AU-15 | Role switch with a new session ID | ✅ | 0.8 | `public/handlers/switch-role.php` · `includes/dashboard_functions.php` |
| AU-16 | Every sign-in event in the audit log — built: sign-in, sign-out, register, reset, phone, social, child sign-in and lockout, role switch; left: failed adult sign-ins, password and 2FA changes | ◐ | 0.10 | `includes/audit_functions.php` · `includes/auth_functions.php` |
| AU-17 | Session list with sign-out per device — built: sign-ins list and sign out of other devices (checked on every request); left: remember me (30 days, adults) | ◐ | 0.8 | `public/handlers/session-revoke.php` · `includes/account_functions.php` |
| AU-18 | Change password while signed in; "password changed" email | ✅ | 0.8 | `public/handlers/account-password-change.php` · `includes/account_functions.php` |
| AU-19 | TOTP for adults — built: optional two-step verification for every adult (set up, sign in, turn off with a code); left: required for school admins, backup codes shown once | ◐ | 0.8 | `public/handlers/account-2fa-setup.php` · `public/account/security.php` |
| AU-20 | Staff WebAuthn security keys and IP allow-list | ☐ | 0.10 | `includes/auth_functions.php` |
| AU-21 | Cloudflare Turnstile on adult sign-up; production cookie name `__Host-iqs` | ☐ | L.1 | `config/security.php` |
| AU-22 | App sign-in and app tokens — built: adult-only scoped tokens (30/90/365 days, hashed, shown once, revocable); left: app sign-in flow for the Android wrapper | ◐ | 2.6 | `public/account/api-tokens.php` · `includes/api_functions.php` |
| AU-23 | School single sign-on (Google Workspace, Microsoft) | ☐ | 2.5 | `includes/oauth_functions.php` |
| AU-24 | Sign in with Apple | ☐ | 3.5 | `config/auth.php` |
